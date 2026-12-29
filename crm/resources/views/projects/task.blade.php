@php($h = fn ($v) => (rtrim(rtrim(number_format((float) $v, 2, ',', ' '), '0'), ',') ?: '0') . ' h')
<x-layouts.app :title="$task->title">
    <p class="head-meta"><a href="{{ route('projects.show', $project) }}"><span dir="ltr">{{ $project->code }}</span> · {{ $project->name }}</a>
        <span @class(['badge', 'ok' => $task->status === 'done', 'info' => $task->status === 'in_progress', 'warn' => $task->status === 'review'])>{{ __('crm.projects.task_statuses.' . $task->status) }}</span></p>
    <div class="cols">
        @if ($canEdit)
            <form method="post" action="{{ route('tasks.update', [$project, $task]) }}" class="panel stack">@csrf @method('put')
                <h2>{{ __('crm.projects.task') }}</h2>
                <div class="field"><label for="title">{{ __('crm.projects.task_title') }}</label><input id="title" name="title" value="{{ old('title', $task->title) }}" maxlength="200" required></div>
                <div class="grid-2">
                    <div class="field"><label for="status">{{ __('crm.quotes.status') }}</label><select id="status" name="status">@foreach (\App\Models\Task::STATUSES as $s)<option value="{{ $s }}" @selected(old('status', $task->status) === $s)>{{ __('crm.projects.task_statuses.' . $s) }}</option>@endforeach</select></div>
                    <div class="field"><label for="priority">{{ __('crm.projects.priority') }}</label><select id="priority" name="priority">@foreach (\App\Models\Task::PRIORITIES as $p)<option value="{{ $p }}" @selected(old('priority', $task->priority) === $p)>{{ __('crm.projects.priorities.' . $p) }}</option>@endforeach</select></div>
                    <div class="field"><label for="assignee_id">{{ __('crm.projects.assignee') }}</label><select id="assignee_id" name="assignee_id"><option value="">{{ __('crm.projects.unassigned') }}</option>@foreach ($staff as $id => $name)<option value="{{ $id }}" @selected((int) old('assignee_id', $task->assignee_id) === $id)>{{ $name }}</option>@endforeach</select></div>
                    <div class="field"><label for="milestone_id">{{ __('crm.projects.milestone') }}</label><select id="milestone_id" name="milestone_id"><option value="">{{ __('crm.projects.no_milestone') }}</option>@foreach ($project->milestones as $ms)<option value="{{ $ms->id }}" @selected((int) old('milestone_id', $task->milestone_id) === $ms->id)>{{ $ms->title }}</option>@endforeach</select></div>
                    <div class="field"><label for="due_date">{{ __('crm.projects.due_date') }}</label><input id="due_date" name="due_date" type="date" value="{{ old('due_date', $task->due_date?->format('Y-m-d')) }}"></div>
                    <div class="field"><label for="estimate_hours">{{ __('crm.projects.estimate') }}</label><input id="estimate_hours" name="estimate_hours" value="{{ old('estimate_hours', $task->estimate_hours !== null ? rtrim(rtrim((string) $task->estimate_hours, '0'), '.') : '') }}" inputmode="decimal" dir="ltr"></div>
                </div>
                <div class="field"><label for="description">{{ __('crm.projects.description') }}</label><textarea id="description" name="description" rows="6" maxlength="10000">{{ old('description', $task->description) }}</textarea></div>
                <p class="actions"><button class="btn primary" type="submit">{{ __('crm.save') }}</button> <a class="btn" href="{{ route('projects.show', $project) }}">{{ __('crm.cancel') }}</a></p>
            </form>
        @else
            <section class="panel">
                <h2>{{ __('crm.projects.task') }}</h2>
                <dl class="facts">
                    <dt>{{ __('crm.projects.priority') }}</dt><dd>{{ __('crm.projects.priorities.' . $task->priority) }}</dd>
                    <dt>{{ __('crm.projects.assignee') }}</dt><dd>{{ $task->assignee?->name ?? '—' }}</dd>
                    <dt>{{ __('crm.projects.due_date') }}</dt><dd>{{ $task->due_date?->format('d/m/Y') ?? '—' }}</dd>
                    <dt>{{ __('crm.projects.estimate') }}</dt><dd dir="ltr">{{ $task->estimate_hours ? $h($task->estimate_hours) : '—' }}</dd>
                </dl>
                @if ($task->description)<p class="prewrap">{{ $task->description }}</p>@endif
                @if ($task->assignee_id === auth()->id())
                    <form method="post" action="{{ route('tasks.move', [$project, $task]) }}" class="inline-fields">@csrf
                        <label for="move-status" class="sr-only">{{ __('crm.quotes.status') }}</label>
                        <select id="move-status" name="status">@foreach (\App\Models\Task::STATUSES as $s)<option value="{{ $s }}" @selected($task->status === $s)>{{ __('crm.projects.task_statuses.' . $s) }}</option>@endforeach</select>
                        <button class="btn" type="submit">{{ __('crm.save') }}</button>
                    </form>
                @endif
            </section>
        @endif
        <section class="panel">
            <div class="panel-head"><h2>{{ __('crm.projects.tabs.time') }}</h2><a class="btn" href="{{ route('projects.show', ['project' => $project, 'tab' => 'time', 'task' => $task->id]) }}">{{ __('crm.projects.log_time') }}</a></div>
            <dl class="facts">
                @forelse ($task->timeEntries as $e)<dt>{{ $e->worked_on->format('d/m/Y') }} · {{ $e->user?->name }}</dt><dd dir="ltr">{{ $h($e->hours) }}</dd>@empty<dt class="muted">{{ __('crm.projects.no_time') }}</dt><dd></dd>@endforelse
                <dt><strong>{{ __('crm.projects.total') }}</strong></dt><dd dir="ltr"><strong>{{ $h($task->timeEntries->sum('hours')) }}</strong>@if ($task->estimate_hours) / {{ $h($task->estimate_hours) }}@endif</dd>
            </dl>
            @if ($canEdit)
                <form method="post" action="{{ route('tasks.destroy', [$project, $task]) }}" data-confirm="{{ __('crm.confirm') }}">@csrf @method('delete')<button class="btn danger small" type="submit">{{ __('crm.projects.delete_task') }}</button></form>
            @endif
        </section>
    </div>
</x-layouts.app>
