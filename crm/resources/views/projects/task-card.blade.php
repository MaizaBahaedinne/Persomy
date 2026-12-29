@php
    $i = array_search($task->status, \App\Models\Task::STATUSES, true);
    $prev = \App\Models\Task::STATUSES[$i - 1] ?? null;
    $next = \App\Models\Task::STATUSES[$i + 1] ?? null;
    $canMove = $canEdit || $task->assignee_id === auth()->id();
@endphp
<article class="task-card prio-{{ $task->priority }}" @if ($canMove) draggable="true" data-task="{{ route('tasks.move', [$project, $task]) }}" @endif>
    <p class="task-title"><a href="{{ route('tasks.edit', [$project, $task]) }}">{{ $task->title }}</a></p>
    <p class="task-meta">
        @if ($task->priority !== 'normal')<span @class(['badge', 'err' => $task->priority === 'urgent', 'warn' => $task->priority === 'high'])>{{ __('crm.projects.priorities.' . $task->priority) }}</span>@endif
        @if ($task->milestone)<span class="muted"><x-icon name="flag" size="13" /> {{ $task->milestone->title }}</span>@endif
        @if ($task->due_date)<span @class(['due', 'late' => $task->isLate()])><x-icon name="calendar" size="13" /> {{ $task->due_date->format('d/m') }}</span>@endif
        @if ($task->estimate_hours)<span class="muted" dir="ltr">{{ rtrim(rtrim((string) $task->estimate_hours, '0'), '.') }} h</span>@endif
        @if ($task->assignee)<span class="avatar small" title="{{ $task->assignee->name }}">{{ \Illuminate\Support\Str::upper(mb_substr($task->assignee->name, 0, 1)) }}</span>@endif
    </p>
    @if ($canMove)
        <div class="task-move">
            @if ($prev)<form method="post" action="{{ route('tasks.move', [$project, $task]) }}">@csrf<input type="hidden" name="status" value="{{ $prev }}"><button class="icon-btn tiny" type="submit" title="{{ __('crm.projects.move_to', ['status' => __('crm.projects.task_statuses.' . $prev)]) }}"><span aria-hidden="true">{{ app()->getLocale() === 'ar' ? '→' : '←' }}</span><span class="sr-only">{{ __('crm.projects.move_to', ['status' => __('crm.projects.task_statuses.' . $prev)]) }}</span></button></form>@endif
            @if ($next)<form method="post" action="{{ route('tasks.move', [$project, $task]) }}">@csrf<input type="hidden" name="status" value="{{ $next }}"><button class="icon-btn tiny" type="submit" title="{{ __('crm.projects.move_to', ['status' => __('crm.projects.task_statuses.' . $next)]) }}"><span aria-hidden="true">{{ app()->getLocale() === 'ar' ? '←' : '→' }}</span><span class="sr-only">{{ __('crm.projects.move_to', ['status' => __('crm.projects.task_statuses.' . $next)]) }}</span></button></form>@endif
        </div>
    @endif
</article>
