<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\TimeEntry;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Temps passé : chacun saisit le sien ; « projects.edit » peut supprimer toutes les saisies. */
class TimeEntryController extends Controller
{
    public function store(Request $request, Project $project): RedirectResponse
    {
        $request->merge(['hours' => Money::parse($request->input('hours'))]);
        $data = $request->validate([
            'worked_on' => ['required', 'date', 'before_or_equal:today'],
            'hours' => ['required', 'decimal:0,2', 'gt:0', 'max:24'],
            'task_id' => ['nullable', 'integer', Rule::exists('tasks', 'id')->where('project_id', $project->id)],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $project->timeEntries()->create($data + ['user_id' => $request->user()->id]);
        return back()->with('status', __('crm.projects.time_saved'));
    }

    public function destroy(Request $request, Project $project, TimeEntry $entry): RedirectResponse
    {
        abort_unless($entry->project_id === $project->id, 404);
        abort_unless($entry->user_id === $request->user()->id || $request->user()->can('projects.edit'), 403);
        $entry->delete();
        return back()->with('status', __('crm.deleted'));
    }
}
