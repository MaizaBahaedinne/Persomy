<?php

namespace App\Http\Controllers;

use App\Models\Milestone;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MilestoneController extends Controller
{
    public function store(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:200'], 'due_date' => ['nullable', 'date']]);
        $project->milestones()->create($data + ['position' => (int) $project->milestones()->max('position') + 1]);
        return back()->with('status', __('crm.projects.milestone_added'));
    }

    public function update(Request $request, Project $project, Milestone $milestone): RedirectResponse
    {
        abort_unless($milestone->project_id === $project->id, 404);
        $data = $request->validate(['title' => ['required', 'string', 'max:200'], 'due_date' => ['nullable', 'date']]);
        $milestone->update($data);
        return back()->with('status', __('crm.saved'));
    }

    public function toggle(Project $project, Milestone $milestone): RedirectResponse
    {
        abort_unless($milestone->project_id === $project->id, 404);
        $milestone->update(['completed_at' => $milestone->completed_at ? null : now()]);
        return back()->with('status', __($milestone->completed_at ? 'crm.projects.milestone_done' : 'crm.projects.milestone_reopened'));
    }

    public function destroy(Project $project, Milestone $milestone): RedirectResponse
    {
        abort_unless($milestone->project_id === $project->id, 404);
        $milestone->delete(); // ses tâches restent, sans jalon
        return back()->with('status', __('crm.deleted'));
    }
}
