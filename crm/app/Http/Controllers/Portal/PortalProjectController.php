<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ClientAccount;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Projets de la société du contact connecté, cochés « visible dans l'espace client » :
 * statut, dates, avancement et jalons. Les tâches internes, le temps et le budget ne sont jamais montrés.
 */
class PortalProjectController extends Controller
{
    public function index(Request $request): View
    {
        $account = $this->account($request);
        $projects = Project::query()->where('company_id', $account->contact->company_id)->where('client_visible', true)
            ->with('tasks:id,project_id,status,estimate_hours')
            ->orderByRaw("CASE WHEN status IN ('planned','active','on_hold') THEN 0 ELSE 1 END")->orderByDesc('start_date')->orderByDesc('id')->get();
        return view('portal.projects', ['account' => $account, 'projects' => $projects]);
    }

    public function show(Request $request, Project $project): View
    {
        $account = $this->account($request);
        abort_unless($project->client_visible && $project->company_id === $account->contact->company_id, 404);
        $project->load(['tasks:id,project_id,status,estimate_hours', 'milestones']);
        // Ordre chronologique pour le client : étapes terminées, puis prévues (par date), puis sans date.
        $project->setRelation('milestones', $project->milestones->sortBy(fn ($m) => [
            $m->completed_at ? 0 : ($m->due_date ? 1 : 2),
            ($m->completed_at ?? $m->due_date)?->getTimestamp() ?? 0,
            (int) $m->position,
        ])->values());
        return view('portal.project', ['account' => $account, 'project' => $project]);
    }

    private function account(Request $request): ClientAccount
    {
        $account = $request->user('client')->load('contact');
        abort_unless($account->is_active && $account->contact?->company_id, 403);
        app()->setLocale(in_array($account->contact->locale, ['fr', 'en', 'ar'], true) ? $account->contact->locale : 'fr');
        return $account;
    }
}
