<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Event;
use App\Models\Lead;
use App\Models\User;
use App\Support\Ical;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Calendrier : chacun gère le sien ; « calendar.all » (super admin, admin) voit et modifie ceux de tous.
 * Les prochaines actions des prospects apparaissent automatiquement comme échéances.
 */
class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $month = CarbonImmutable::createFromFormat('!Y-m', (string) $request->query('m', now()->format('Y-m'))) ?: CarbonImmutable::now()->startOfMonth();
        $gridStart = $month->startOfMonth()->startOfWeek(CarbonImmutable::MONDAY);
        $gridEnd = $month->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);
        $seeAll = $user->can('calendar.all');
        $who = $seeAll && $request->filled('user') ? (int) $request->query('user') : ($seeAll ? null : $user->id);

        $events = Event::query()->with('user.admin')
            ->when($who, fn ($q) => $q->where('user_id', $who))
            ->where('starts_at', '<=', $gridEnd->endOfDay())->where('ends_at', '>=', $gridStart)
            ->orderBy('starts_at')->get();
        $deadlines = $user->can('leads.view')
            ? Lead::query()->whereNull('closed_at')->whereDate('next_action_on', '>=', $gridStart)->whereDate('next_action_on', '<=', $gridEnd)
                ->when($who, fn ($q) => $q->where('owner_id', $who))->get()
            : collect();

        // Échéances des tâches (de la personne affichée) et jalons des projets ouverts.
        $tasks = $user->can('projects.view')
            ? \App\Models\Task::query()->with('project:id,name')->where('status', '!=', 'done')->whereDate('due_date', '>=', $gridStart)->whereDate('due_date', '<=', $gridEnd)
                ->when($who, fn ($q) => $q->where('assignee_id', $who))->whereHas('project', fn ($q) => $q->whereIn('status', \App\Models\Project::OPEN))->get()
            : collect();
        $milestones = $user->can('projects.view')
            ? \App\Models\Milestone::query()->with('project:id,name')->whereNull('completed_at')->whereDate('due_date', '>=', $gridStart)->whereDate('due_date', '<=', $gridEnd)
                ->whereHas('project', fn ($q) => $q->whereIn('status', \App\Models\Project::OPEN))->get()
            : collect();

        // Regroupement par jour (un événement sur plusieurs jours apparaît chaque jour).
        $days = [];
        for ($d = $gridStart; $d <= $gridEnd; $d = $d->addDay()) {
            $key = $d->toDateString();
            $days[$key] = [
                'date' => $d,
                'events' => $events->filter(fn (Event $e) => $e->starts_at->toDateString() <= $key && $e->ends_at->toDateString() >= $key)->values(),
                'deadlines' => $deadlines->filter(fn (Lead $l) => $l->next_action_on->toDateString() === $key)->values(),
                'tasks' => $tasks->filter(fn ($t) => $t->due_date->toDateString() === $key)->values(),
                'milestones' => $milestones->filter(fn ($m) => $m->due_date->toDateString() === $key)->values(),
            ];
        }

        return view('calendar.index', [
            'month' => $month,
            'days' => $days,
            'upcoming' => Event::query()->when($who, fn ($q) => $q->where('user_id', $who))->where('ends_at', '>=', now())->orderBy('starts_at')->limit(15)->get(),
            'users' => $seeAll ? User::query()->with('admin')->where('is_active', true)->get()->mapWithKeys(fn (User $u) => [$u->id => $u->name]) : collect(),
            'who' => $who,
            'feedUrl' => $user->ical_token ? route('calendar.feed', $user->ical_token) : null,
        ]);
    }

    public function create(Request $request): View
    {
        $date = CarbonImmutable::parse((string) $request->query('date', now()->toDateString()))->setTime(9, 0);
        return view('calendar.form', $this->formData($request, new Event([
            'starts_at' => $date, 'ends_at' => $date->addHour(), 'user_id' => $request->user()->id,
            'related_type' => $request->query('related_type'), 'related_id' => $request->query('related_id'),
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $event = Event::query()->create($this->validated($request));
        return redirect()->route('calendar.index', ['m' => $event->starts_at->format('Y-m')])->with('status', __('crm.saved'));
    }

    public function edit(Request $request, Event $event): View
    {
        $this->authorizeEvent($request, $event);
        return view('calendar.form', $this->formData($request, $event));
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($request, $event);
        $event->update($this->validated($request));
        return redirect()->route('calendar.index', ['m' => $event->starts_at->format('Y-m')])->with('status', __('crm.saved'));
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeEvent($request, $event);
        $event->delete();
        return redirect()->route('calendar.index')->with('status', __('crm.deleted'));
    }

    /** Crée ou remplace le jeton du flux iCal : l'ancienne URL cesse aussitôt de fonctionner. */
    public function regenerateToken(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['ical_token' => Str::random(48)])->save();
        return back()->with('status', __('crm.calendar.feed_regenerated'));
    }

    /** Flux iCal privé (abonnement téléphone, Outlook, Thunderbird). */
    public function feed(string $token): Response
    {
        $user = User::query()->where('ical_token', $token)->first();
        abort_if($user === null || !$user->canSignIn(), 404);
        $events = Event::query()->where('user_id', $user->id)->where('ends_at', '>=', now()->subDays(90))->orderBy('starts_at')->get();
        $deadlines = $user->can('leads.view')
            ? Lead::query()->whereNull('closed_at')->whereNotNull('next_action_on')->where('owner_id', $user->id)->get()
            : collect();
        return response(Ical::calendar($events, $deadlines), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="persomy-crm.ics"',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    private function authorizeEvent(Request $request, Event $event): void
    {
        abort_unless($event->user_id === $request->user()->id || $request->user()->can('calendar.all'), 403);
    }

    /** @return array<string,mixed> */
    private function formData(Request $request, Event $event): array
    {
        $seeAll = $request->user()->can('calendar.all');
        return [
            'event' => $event,
            'users' => $seeAll ? User::query()->with('admin')->where('is_active', true)->get()->mapWithKeys(fn (User $u) => [$u->id => $u->name]) : collect(),
            'companies' => Company::query()->orderBy('name')->pluck('name', 'id'),
            'leads' => Lead::query()->whereNull('closed_at')->orderBy('title')->pluck('title', 'id'),
        ];
    }

    /** @return array<string,mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:200'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after_or_equal:starts_at'],
            'related' => ['nullable', 'string', 'regex:/^(company|lead):\d+$/'],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
        ]);
        $data['all_day'] = $request->boolean('all_day');
        if ($data['all_day']) {
            $data['starts_at'] = CarbonImmutable::parse($data['starts_at'])->startOfDay();
            $data['ends_at'] = CarbonImmutable::parse($data['ends_at'])->endOfDay()->startOfMinute();
        }
        [$type, $id] = !empty($data['related']) ? explode(':', $data['related']) : [null, null];
        if ($type !== null) {
            abort_unless(Relation::getMorphedModel($type)::query()->whereKey($id)->exists(), 422);
        }
        unset($data['related']);
        $data['related_type'] = $type;
        $data['related_id'] = $id;
        // Seul calendar.all peut créer un événement pour quelqu'un d'autre.
        $data['user_id'] = $request->user()->can('calendar.all') && !empty($data['user_id']) ? (int) $data['user_id'] : $request->user()->id;
        return $data;
    }
}
