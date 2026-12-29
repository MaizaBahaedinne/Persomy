<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Currency;
use App\Models\Project;
use App\Models\Quote;
use App\Models\Setting;
use App\Models\Task;
use App\Models\User;
use App\Services\ProjectService;
use App\Site\PortfolioLink;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public const TABS = ['board', 'list', 'milestones', 'time', 'overview'];

    public function __construct(private readonly ProjectService $service)
    {
    }

    public function index(Request $request): View
    {
        $status = $request->query('status', 'open');
        $manager = $request->integer('manager') ?: null;
        $q = trim((string) $request->query('q', ''));
        $projects = Project::query()->with(['company:id,name', 'manager.admin', 'tasks:id,project_id,status,estimate_hours,due_date'])
            ->withSum('timeEntries as hours_spent', 'hours')
            ->when($status === 'open', fn ($query) => $query->whereIn('status', Project::OPEN))
            ->when(in_array($status, Project::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->when($manager, fn ($query) => $query->where('manager_id', $manager))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%")
                ->orWhereIn('company_id', Company::query()->where('name', 'like', "%{$q}%")->select('id'))))
            ->orderByRaw('due_date is null')->orderBy('due_date')->orderByDesc('id')
            ->paginate(24)->withQueryString();
        return view('projects.index', ['projects' => $projects, 'status' => $status, 'manager' => $manager, 'q' => $q, 'managers' => $this->staff()]);
    }

    public function create(Request $request): View
    {
        $company = Company::query()->find($request->integer('company'));
        return view('projects.form', $this->formData(new Project([
            'company_id' => $company?->id, 'status' => 'planned', 'start_date' => today(), 'manager_id' => $request->user()->id,
            'currency' => $company?->currency ?? Setting::get('company.currency', 'TND'),
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $project = $this->service->create($this->validated($request), $request->user());
        return redirect()->route('projects.show', $project)->with('status', __('crm.projects.created', ['code' => $project->code]));
    }

    public function show(Request $request, Project $project): View
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'board';
        $project->load(['company', 'quote', 'manager.admin', 'milestones', 'tasks.assignee.admin', 'tasks.milestone']);
        $user = $request->user();
        return view('projects.show', [
            'project' => $project,
            'tab' => $tab,
            'figures' => $this->service->figures($project),
            'staff' => $this->staff(),
            'canEdit' => $user->can('projects.edit'),
            'entries' => $tab === 'time' ? $project->timeEntries()->with(['user.admin', 'task:id,title'])->limit(200)->get() : collect(),
            'byUser' => $tab === 'time' ? $project->timeEntries()->selectRaw('user_id, sum(hours) as total')->groupBy('user_id')->with('user.admin')->get() : collect(),
        ]);
    }

    public function edit(Project $project): View
    {
        return view('projects.form', $this->formData($project));
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $data = $this->validated($request, $project);
        $project->fill($data);
        if ($project->isDirty('status')) {
            $project->completed_at = $project->status === 'completed' ? now() : null;
        }
        $project->save();
        return redirect()->route('projects.show', $project)->with('status', __('crm.saved'));
    }

    public function destroy(Project $project): RedirectResponse
    {
        if ($project->timeEntries()->exists()) {
            return back()->withErrors(['status' => __('crm.projects.has_time')]);
        }
        $project->delete();
        return redirect()->route('projects.index')->with('status', __('crm.deleted'));
    }

    /** Réalisations du site → projets terminés (droits : site.manage + projects.edit). */
    public function importFromSite(Request $request, PortfolioLink $link): RedirectResponse
    {
        abort_unless($request->user()->can('projects.edit'), 403);
        ['created' => $count, 'skipped' => $skipped] = $link->importAll($request->user());
        $message = trans_choice('crm.projects.imported_from_site', $count, ['count' => $count])
            . ($skipped > 0 ? ' ' . trans_choice('crm.projects.import_skipped', $skipped, ['count' => $skipped]) : '');
        return redirect()->route('projects.index', ['status' => 'completed'])->with('status', $message);
    }

    /** Crée (ou ouvre) la réalisation du site liée au projet. */
    public function publishToSite(Project $project, PortfolioLink $link): RedirectResponse
    {
        $created = $project->site_project_id === null;
        $id = $link->publish($project);
        return redirect()->route('site.edit', ['realisations', $id])->with('status', __($created ? 'crm.projects.site_created' : 'crm.projects.site_linked'));
    }

    public function fromQuote(Request $request, Quote $quote): RedirectResponse
    {
        $existing = $quote->status === 'accepted' ? \App\Models\Project::query()->where('quote_id', $quote->id)->exists() : false;
        $project = $this->service->fromQuote($quote, $request->user());
        return redirect()->route('projects.show', $project)->with('status', $existing ? __('crm.projects.already_exists') : __('crm.projects.created_from_quote'));
    }

    /** Utilisateurs actifs du CRM (chef de projet, responsable de tâche). @return Collection<int,string> */
    public static function staff(): Collection
    {
        return User::query()->with('admin')->where('is_active', true)->get()->filter(fn (User $u) => $u->canSignIn())
            ->mapWithKeys(fn (User $u) => [$u->id => $u->name])->sort();
    }

    /** @return array<string,mixed> */
    private function formData(Project $project): array
    {
        return [
            'project' => $project,
            'companies' => Company::query()->where('status', '!=', 'inactive')->orWhere('id', $project->company_id)->orderBy('name')->get(['id', 'name']),
            'currencies' => Currency::query()->where('is_active', true)->orderBy('code')->pluck('code'),
            'staff' => $this->staff(),
        ];
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, ?Project $project = null): array
    {
        $request->merge(['budget_amount' => Money::parse($request->input('budget_amount')), 'budget_hours' => Money::parse($request->input('budget_hours'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')],
            'manager_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'status' => ['required', Rule::in(Project::STATUSES)],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'budget_amount' => ['nullable', 'decimal:0,3', 'min:0', 'max:999999999'],
            'currency' => ['required', 'string', 'size:3', Rule::exists('currencies', 'code')],
            'budget_hours' => ['nullable', 'decimal:0,2', 'min:0', 'max:99999'],
            'description' => ['nullable', 'string', 'max:5000'],
            'client_visible' => ['boolean'],
        ]);
        $data['client_visible'] = $request->boolean('client_visible');
        return $data;
    }
}
