<x-layouts.app :title="__('crm.nav.my_tasks')">
    @php($total = collect($groups)->sum(fn ($g) => $g->count()))
    @if ($total === 0)
        <p class="panel muted">{{ __('crm.projects.my_tasks_empty') }}</p>
    @endif
    @foreach ($groups as $key => $tasks)
        @if ($tasks->isNotEmpty())
            <h2 class="h-section">{{ __('crm.projects.my_groups.' . $key) }} <span class="count">{{ $tasks->count() }}</span></h2>
            <div class="table-wrap">
                <table>
                    <thead><tr><th scope="col">{{ __('crm.projects.task_title') }}</th><th scope="col">{{ __('crm.nav.projects') }}</th><th scope="col">{{ __('crm.projects.priority') }}</th><th scope="col">{{ __('crm.projects.due_date') }}</th><th scope="col">{{ __('crm.quotes.status') }}</th></tr></thead>
                    <tbody>
                    @foreach ($tasks as $task)
                        <tr>
                            <td><a href="{{ route('tasks.edit', [$task->project_id, $task]) }}">{{ $task->title }}</a></td>
                            <td><a href="{{ route('projects.show', $task->project_id) }}">{{ $task->project->name }}</a></td>
                            <td>@if ($task->priority !== 'normal')<span @class(['badge', 'err' => $task->priority === 'urgent', 'warn' => $task->priority === 'high'])>{{ __('crm.projects.priorities.' . $task->priority) }}</span>@else{{ __('crm.projects.priorities.normal') }}@endif</td>
                            <td>@if ($task->due_date)<span @class(['due', 'late' => $task->isLate()])>{{ $task->due_date->format('d/m/Y') }}</span>@else — @endif</td>
                            <td>
                                <form method="post" action="{{ route('tasks.move', [$task->project_id, $task]) }}" class="inline-fields">@csrf
                                    <label for="st-{{ $task->id }}" class="sr-only">{{ __('crm.quotes.status') }}</label>
                                    <select id="st-{{ $task->id }}" name="status">@foreach (\App\Models\Task::STATUSES as $s)<option value="{{ $s }}" @selected($task->status === $s)>{{ __('crm.projects.task_statuses.' . $s) }}</option>@endforeach</select>
                                    <button class="btn small" type="submit">{{ __('crm.save') }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endforeach
</x-layouts.app>
