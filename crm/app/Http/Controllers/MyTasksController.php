<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Tâches ouvertes de l'utilisateur, tous projets confondus : en retard, aujourd'hui, à venir, sans échéance. */
class MyTasksController extends Controller
{
    public function __invoke(Request $request): View
    {
        $tasks = Task::query()->where('assignee_id', $request->user()->id)->where('status', '!=', 'done')
            ->whereHas('project', fn ($q) => $q->whereIn('status', \App\Models\Project::OPEN))
            ->with('project:id,code,name')->orderByRaw('due_date is null')->orderBy('due_date')->orderBy('priority')->get();
        $today = today();
        return view('projects.my-tasks', ['groups' => [
            'overdue' => $tasks->filter(fn (Task $t) => $t->due_date && $t->due_date->lt($today)),
            'today' => $tasks->filter(fn (Task $t) => $t->due_date && $t->due_date->isSameDay($today)),
            'upcoming' => $tasks->filter(fn (Task $t) => $t->due_date && $t->due_date->gt($today)),
            'no_date' => $tasks->filter(fn (Task $t) => $t->due_date === null),
        ]]);
    }
}
