@php
    $m = fn ($v) => \App\Support\Money::format($v, $project->currency, app()->getLocale());
    $h = fn ($v) => (rtrim(rtrim(number_format((float) $v, 2, ',', ' '), '0'), ',') ?: '0') . ' h';
    $tabs = ['board' => 'tasks', 'list' => 'quotes', 'milestones' => 'flag', 'time' => 'clock', 'overview' => 'dashboard'];
@endphp
<x-layouts.app :title="$project->name">
    <div class="toolbar between">
        <p class="head-meta">
            <span class="project-code" dir="ltr">{{ $project->code }}</span>
            @include('projects.status')
            <a href="{{ route('companies.show', $project->company) }}">{{ $project->company->name }}</a>
            @if ($project->manager)<span class="muted">· {{ $project->manager->name }}</span>@endif
            @if ($project->due_date)<span class="muted">· {{ __('crm.projects.due_on', ['date' => $project->due_date->format('d/m/Y')]) }}</span>@endif
        </p>
        <div class="actions">
            <div class="progress-inline" data-progress>@include('projects.progress')</div>
            @if ($canEdit && auth()->user()->can('site.manage'))
                <form method="post" action="{{ route('projects.publish-site', $project) }}">@csrf<button class="btn" type="submit">{{ $project->site_project_id ? __('crm.projects.site_open') : __('crm.projects.site_publish') }}</button></form>
            @endif
            @if ($canEdit)<a class="btn" href="{{ route('projects.edit', $project) }}">{{ __('crm.edit') }}</a>@endif
        </div>
    </div>

    <nav class="tabs" aria-label="{{ __('crm.projects.views') }}">
        @foreach ($tabs as $key => $icon)
            <a href="{{ route('projects.show', ['project' => $project, 'tab' => $key]) }}" @class(['on' => $tab === $key]) @if ($tab === $key) aria-current="page" @endif><x-icon :name="$icon" size="16" /> {{ __('crm.projects.tabs.' . $key) }}</a>
        @endforeach
    </nav>

    @if (in_array($tab, ['board', 'list'], true) && $canEdit)
        <form method="post" action="{{ route('tasks.store', $project) }}" class="quick-add panel">@csrf
            <label for="new-title" class="sr-only">{{ __('crm.projects.task_title') }}</label>
            <input id="new-title" name="title" placeholder="{{ __('crm.projects.new_task_placeholder') }}" maxlength="200" required>
            <label for="new-assignee" class="sr-only">{{ __('crm.projects.assignee') }}</label>
            <select id="new-assignee" name="assignee_id"><option value="">{{ __('crm.projects.unassigned') }}</option>@foreach ($staff as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>
            @if ($project->milestones->isNotEmpty())
                <label for="new-milestone" class="sr-only">{{ __('crm.projects.milestone') }}</label>
                <select id="new-milestone" name="milestone_id"><option value="">{{ __('crm.projects.no_milestone') }}</option>@foreach ($project->milestones as $ms)<option value="{{ $ms->id }}">{{ $ms->title }}</option>@endforeach</select>
            @endif
            <label for="new-due" class="sr-only">{{ __('crm.projects.due_date') }}</label>
            <input id="new-due" name="due_date" type="date">
            <button class="btn primary" type="submit">{{ __('crm.projects.add_task') }}</button>
        </form>
    @endif

    @if ($tab === 'board')
        <div class="board" data-board>
            @foreach (\App\Models\Task::STATUSES as $s)
                @php($col = $project->tasks->where('status', $s))
                <section class="board-col col-{{ $s }}" data-column="{{ $s }}" aria-labelledby="col-{{ $s }}">
                    <h2 id="col-{{ $s }}">{{ __('crm.projects.task_statuses.' . $s) }} <span class="count" data-count>{{ $col->count() }}</span></h2>
                    <div class="board-drop" data-drop>
                        @foreach ($col as $task)@include('projects.task-card')@endforeach
                    </div>
                </section>
            @endforeach
        </div>
        <p class="help" data-board-error hidden role="alert">{{ __('crm.projects.move_failed') }}</p>

    @elseif ($tab === 'list')
        <div class="table-wrap">
            <table>
                <thead><tr><th scope="col">{{ __('crm.projects.task_title') }}</th><th scope="col">{{ __('crm.quotes.status') }}</th><th scope="col">{{ __('crm.projects.priority') }}</th><th scope="col">{{ __('crm.projects.assignee') }}</th><th scope="col">{{ __('crm.projects.milestone') }}</th><th scope="col">{{ __('crm.projects.due_date') }}</th><th scope="col" class="num">{{ __('crm.projects.estimate') }}</th></tr></thead>
                <tbody>
                @forelse ($project->tasks->sortBy([fn ($a, $b) => array_search($a->status, \App\Models\Task::STATUSES) <=> array_search($b->status, \App\Models\Task::STATUSES)]) as $task)
                    <tr @class(['done' => $task->status === 'done'])>
                        <td><a href="{{ route('tasks.edit', [$project, $task]) }}">{{ $task->title }}</a></td>
                        <td><span @class(['badge', 'ok' => $task->status === 'done', 'info' => $task->status === 'in_progress', 'warn' => $task->status === 'review'])>{{ __('crm.projects.task_statuses.' . $task->status) }}</span></td>
                        <td>{{ __('crm.projects.priorities.' . $task->priority) }}</td>
                        <td>{{ $task->assignee?->name ?? '—' }}</td>
                        <td>{{ $task->milestone?->title ?? '—' }}</td>
                        <td>@if ($task->due_date)<span @class(['due', 'late' => $task->isLate()])>{{ $task->due_date->format('d/m/Y') }}</span>@else — @endif</td>
                        <td class="num" dir="ltr">{{ $task->estimate_hours ? $h($task->estimate_hours) : '' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">{{ __('crm.projects.no_tasks') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

    @elseif ($tab === 'milestones')
        <section class="panel">
            <ol class="ms-timeline">
                @forelse ($project->milestones as $ms)
                    @php($msTasks = $project->tasks->where('milestone_id', $ms->id))
                    <li @class(['done' => $ms->completed_at, 'late' => $ms->isLate()])>
                        <div class="timeline-head">
                            <strong>{{ $ms->title }}</strong>
                            <span class="muted">{{ $ms->due_date?->format('d/m/Y') ?? __('crm.projects.no_date') }}</span>
                            @if ($ms->completed_at)<span class="badge ok">{{ __('crm.projects.milestone_reached') }}</span>@elseif ($ms->isLate())<span class="badge err">{{ __('crm.projects.late') }}</span>@endif
                            <span class="muted">{{ trans_choice('crm.projects.tasks_done_of', $msTasks->count(), ['done' => $msTasks->where('status', 'done')->count(), 'n' => $msTasks->count()]) }}</span>
                        </div>
                        @if ($canEdit)
                            <div class="actions">
                                <form method="post" action="{{ route('milestones.toggle', [$project, $ms]) }}">@csrf<button class="btn small" type="submit">{{ $ms->completed_at ? __('crm.projects.reopen') : __('crm.projects.mark_reached') }}</button></form>
                                <details class="inline-edit"><summary class="btn small">{{ __('crm.edit') }}</summary>
                                    <form method="post" action="{{ route('milestones.update', [$project, $ms]) }}" class="inline-fields">@csrf @method('put')
                                        <label class="sr-only" for="ms-title-{{ $ms->id }}">{{ __('crm.projects.milestone') }}</label><input id="ms-title-{{ $ms->id }}" name="title" value="{{ $ms->title }}" maxlength="200" required>
                                        <label class="sr-only" for="ms-due-{{ $ms->id }}">{{ __('crm.projects.due_date') }}</label><input id="ms-due-{{ $ms->id }}" name="due_date" type="date" value="{{ $ms->due_date?->format('Y-m-d') }}">
                                        <button class="btn small primary" type="submit">{{ __('crm.save') }}</button>
                                    </form>
                                </details>
                                <form method="post" action="{{ route('milestones.destroy', [$project, $ms]) }}" data-confirm="{{ __('crm.projects.confirm_delete_milestone') }}">@csrf @method('delete')<button class="btn small danger" type="submit">{{ __('crm.delete') }}</button></form>
                            </div>
                        @endif
                    </li>
                @empty
                    <li class="muted">{{ __('crm.projects.no_milestones') }}</li>
                @endforelse
            </ol>
            @if ($canEdit)
                <form method="post" action="{{ route('milestones.store', $project) }}" class="quick-add">@csrf
                    <label for="ms-new" class="sr-only">{{ __('crm.projects.milestone') }}</label>
                    <input id="ms-new" name="title" placeholder="{{ __('crm.projects.new_milestone_placeholder') }}" maxlength="200" required>
                    <label for="ms-new-due" class="sr-only">{{ __('crm.projects.due_date') }}</label>
                    <input id="ms-new-due" name="due_date" type="date">
                    <button class="btn primary" type="submit">{{ __('crm.projects.add_milestone') }}</button>
                </form>
            @endif
        </section>

    @elseif ($tab === 'time')
        <div class="cols">
            <section class="panel">
                <h2>{{ __('crm.projects.log_time') }}</h2>
                <form method="post" action="{{ route('time.store', $project) }}" class="stack">@csrf
                    <div class="grid-2">
                        <div class="field"><label for="worked_on">{{ __('crm.projects.worked_on') }}</label><input id="worked_on" name="worked_on" type="date" value="{{ old('worked_on', today()->format('Y-m-d')) }}" max="{{ today()->format('Y-m-d') }}" required></div>
                        <div class="field"><label for="hours">{{ __('crm.projects.hours_spent') }}</label><input id="hours" name="hours" value="{{ old('hours') }}" inputmode="decimal" dir="ltr" required placeholder="1,5"></div>
                        <div class="field span-2"><label for="task_id">{{ __('crm.projects.task') }}</label>
                            <select id="task_id" name="task_id"><option value="">—</option>@foreach ($project->tasks as $t)<option value="{{ $t->id }}" @selected((int) old('task_id', request('task')) === $t->id)>{{ $t->title }}</option>@endforeach</select></div>
                        <div class="field span-2"><label for="note">{{ __('crm.projects.note') }}</label><input id="note" name="note" value="{{ old('note') }}" maxlength="500"></div>
                    </div>
                    <p><button class="btn primary" type="submit">{{ __('crm.save') }}</button></p>
                </form>
            </section>
            <section class="panel">
                <h2>{{ __('crm.projects.time_by_person') }}</h2>
                <dl class="facts">
                    @forelse ($byUser as $row)<dt>{{ $row->user?->name }}</dt><dd dir="ltr">{{ $h($row->total) }}</dd>@empty<dt class="muted">{{ __('crm.none') }}</dt><dd></dd>@endforelse
                    <dt><strong>{{ __('crm.projects.total') }}</strong></dt><dd dir="ltr"><strong>{{ $h($figures['hours']) }}</strong>@if ($project->budget_hours) / {{ $h($project->budget_hours) }}@endif</dd>
                </dl>
            </section>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th scope="col">{{ __('crm.projects.worked_on') }}</th><th scope="col">{{ __('crm.projects.person') }}</th><th scope="col">{{ __('crm.projects.task') }}</th><th scope="col">{{ __('crm.projects.note') }}</th><th scope="col" class="num">{{ __('crm.projects.hours_spent') }}</th><th scope="col"><span class="sr-only">{{ __('crm.actions') }}</span></th></tr></thead>
                <tbody>
                @forelse ($entries as $e)
                    <tr>
                        <td>{{ $e->worked_on->format('d/m/Y') }}</td><td>{{ $e->user?->name }}</td><td>{{ $e->task?->title ?? '—' }}</td><td>{{ $e->note }}</td>
                        <td class="num" dir="ltr">{{ $h($e->hours) }}</td>
                        <td>@if ($e->user_id === auth()->id() || $canEdit)<form method="post" action="{{ route('time.destroy', [$project, $e]) }}" data-confirm="{{ __('crm.confirm') }}">@csrf @method('delete')<button class="btn small" type="submit">{{ __('crm.delete') }}</button></form>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">{{ __('crm.projects.no_time') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

    @else
        <div class="cols">
            <section class="panel">
                <h2>{{ __('crm.projects.general') }}</h2>
                <dl class="facts">
                    <dt>{{ __('crm.quotes.client') }}</dt><dd><a href="{{ route('companies.show', $project->company) }}">{{ $project->company->name }}</a></dd>
                    @if ($project->quote)<dt>{{ __('crm.quotes.quote') }}</dt><dd>@can('quotes.view')<a href="{{ route('quotes.show', $project->quote) }}" dir="ltr">{{ $project->quote->reference() }}</a>@else<span dir="ltr">{{ $project->quote->reference() }}</span>@endcan</dd>@endif
                    <dt>{{ __('crm.projects.manager') }}</dt><dd>{{ $project->manager?->name ?? '—' }}</dd>
                    <dt>{{ __('crm.projects.start_date') }}</dt><dd>{{ $project->start_date?->format('d/m/Y') ?? '—' }}</dd>
                    <dt>{{ __('crm.projects.due_date') }}</dt><dd>{{ $project->due_date?->format('d/m/Y') ?? '—' }}</dd>
                    <dt>{{ __('crm.projects.client_visible') }}</dt><dd>{{ $project->client_visible ? __('crm.yes') : __('crm.no') }}</dd>
                </dl>
                @if ($project->description)<p class="prewrap">{{ $project->description }}</p>@endif
            </section>
            <section class="panel">
                <h2>{{ __('crm.projects.budget') }}</h2>
                <dl class="facts">
                    <dt>{{ __('crm.projects.budget_amount') }}</dt><dd dir="ltr">{{ $project->budget_amount !== null ? $m($project->budget_amount) : '—' }}</dd>
                    @can('invoices.view')
                        <dt>{{ __('crm.projects.invoiced') }}</dt><dd dir="ltr">{{ $m($figures['invoiced']) }}@if ((float) $project->budget_amount > 0) <span class="muted">({{ (int) round($figures['invoiced'] / (float) $project->budget_amount * 100) }} %)</span>@endif</dd>
                    @endcan
                    <dt>{{ __('crm.projects.budget_hours') }}</dt><dd dir="ltr">{{ $project->budget_hours ? $h($project->budget_hours) : '—' }}</dd>
                    <dt>{{ __('crm.projects.estimated') }}</dt><dd dir="ltr">{{ $h($figures['estimate']) }}</dd>
                    <dt>{{ __('crm.projects.hours_logged') }}</dt><dd dir="ltr">{{ $h($figures['hours']) }}@if ((float) $project->budget_hours > 0 && $figures['hours'] > (float) $project->budget_hours) <span class="badge err">{{ __('crm.projects.over_budget') }}</span>@endif</dd>
                </dl>
                @if (auth()->user()->can('suppliers.view') || auth()->user()->can('supplier-invoices.edit'))
                    <h3>{{ __('crm.projects.costs') }}</h3>
                    <dl class="facts">
                        <dt>{{ __('crm.projects.costs_invoiced') }}</dt><dd dir="ltr">{{ $m($figures['costs']) }}</dd>
                        @if ($figures['committed'] > 0)<dt>{{ __('crm.projects.costs_committed') }}</dt><dd dir="ltr">{{ $m($figures['committed']) }}</dd>@endif
                        @can('invoices.view')
                            <dt><strong>{{ __('crm.projects.margin') }}</strong></dt><dd dir="ltr"><strong @class(['neg' => $figures['margin'] < 0])>{{ $m($figures['margin']) }}</strong>@if ($figures['invoiced'] > 0) <span class="muted">({{ (int) round($figures['margin'] / $figures['invoiced'] * 100) }} %)</span>@endif</dd>
                        @endcan
                    </dl>
                    <p class="help">{{ __('crm.projects.costs_help') }}</p>
                    <p class="actions">
                        @can('suppliers.edit')<a class="btn small" href="{{ route('purchase-orders.create', ['project' => $project->id]) }}">{{ __('crm.purchases.new') }}</a>@endcan
                        @can('suppliers.view')<a class="btn small" href="{{ route('purchase-orders.index', ['q' => $project->code]) }}">{{ __('crm.nav.purchase_orders') }}</a>@endcan
                    </p>
                @endif
            </section>
        </div>
    @endif
</x-layouts.app>
