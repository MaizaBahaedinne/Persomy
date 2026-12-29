<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Services\ProjectService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Tâches d'un projet. Modifier : droit « projects.edit » ; changer le statut : aussi la personne responsable. */
class TaskController extends Controller
{
    public function __construct(private readonly ProjectService $service)
    {
    }

    public function store(Request $request, Project $project): RedirectResponse
    {
        $data = $this->validated($request, $project);
        $data['position'] = (int) $project->tasks()->where('status', $data['status'] ?? 'todo')->max('position') + 1;
        $project->tasks()->create($data + ['created_by' => $request->user()->id]);
        return back()->with('status', __('crm.projects.task_added'));
    }

    public function edit(Request $request, Project $project, Task $task): View
    {
        $this->belongs($project, $task);
        return view('projects.task', [
            'project' => $project, 'task' => $task->load(['assignee.admin', 'timeEntries.user.admin']), 'staff' => ProjectController::staff(),
            'canEdit' => $request->user()->can('projects.edit'),
        ]);
    }

    public function update(Request $request, Project $project, Task $task): RedirectResponse
    {
        $this->belongs($project, $task);
        abort_unless($request->user()->can('projects.edit'), 403);
        $task->update($this->validated($request, $project));
        return redirect()->route('projects.show', $project)->with('status', __('crm.saved'));
    }

    public function destroy(Request $request, Project $project, Task $task): RedirectResponse
    {
        $this->belongs($project, $task);
        abort_unless($request->user()->can('projects.edit'), 403);
        $task->delete();
        return redirect()->route('projects.show', $project)->with('status', __('crm.deleted'));
    }

    /** Changement de colonne (boutons sans JavaScript, ou glisser-déposer en JSON). */
    public function move(Request $request, Project $project, Task $task): RedirectResponse|JsonResponse
    {
        $this->belongs($project, $task);
        $user = $request->user();
        abort_unless($user->can('projects.edit') || $task->assignee_id === $user->id, 403);
        $request->validate(['status' => ['required', Rule::in(Task::STATUSES)]]);
        $this->service->moveTask($task, $request->input('status'));
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'progress' => $project->fresh()->progress()]);
        }
        return back()->with('status', __('crm.projects.task_moved', ['status' => __('crm.projects.task_statuses.' . $task->status)]));
    }

    private function belongs(Project $project, Task $task): void
    {
        abort_unless($task->project_id === $project->id, 404);
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, Project $project): array
    {
        $request->merge(['estimate_hours' => Money::parse($request->input('estimate_hours'))]);
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:10000'],
            'status' => ['sometimes', Rule::in(Task::STATUSES)],
            'priority' => ['sometimes', Rule::in(Task::PRIORITIES)],
            'assignee_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
            'milestone_id' => ['nullable', 'integer', Rule::exists('milestones', 'id')->where('project_id', $project->id)],
            'due_date' => ['nullable', 'date'],
            'estimate_hours' => ['nullable', 'decimal:0,2', 'min:0', 'max:9999'],
        ]);
    }
}
