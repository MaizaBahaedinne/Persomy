<x-layouts.app :title="__('crm.nav.projects')">
    <div class="toolbar between">
        <form method="get" class="filters" role="search">
            <label for="q" class="sr-only">{{ __('crm.search') }}</label>
            <input id="q" name="q" value="{{ $q }}" placeholder="{{ __('crm.projects.search_placeholder') }}" maxlength="100">
            <label for="status" class="sr-only">{{ __('crm.quotes.status') }}</label>
            <select id="status" name="status">
                <option value="open" @selected($status === 'open')>{{ __('crm.projects.open') }}</option>
                <option value="all" @selected($status === 'all')>{{ __('crm.all') }}</option>
                @foreach (\App\Models\Project::STATUSES as $s)<option value="{{ $s }}" @selected($status === $s)>{{ __('crm.projects.statuses.' . $s) }}</option>@endforeach
            </select>
            <label for="manager" class="sr-only">{{ __('crm.projects.manager') }}</label>
            <select id="manager" name="manager">
                <option value="">{{ __('crm.projects.all_managers') }}</option>
                @foreach ($managers as $id => $name)<option value="{{ $id }}" @selected($manager === $id)>{{ $name }}</option>@endforeach
            </select>
            <button class="btn" type="submit">{{ __('crm.filter') }}</button>
        </form>
        @can('projects.edit')
            <div class="actions">
                @can('site.manage')<form method="post" action="{{ route('site.realisations.import') }}">@csrf<button class="btn" type="submit" title="{{ __('crm.projects.import_site_help') }}">{{ __('crm.projects.import_site') }}</button></form>@endcan
                <a class="btn primary" href="{{ route('projects.create') }}">{{ __('crm.projects.new') }}</a>
            </div>
        @endcan
    </div>

    @if ($projects->isEmpty())
        <p class="panel muted">{{ __('crm.projects.empty') }}</p>
    @else
        <div class="project-grid">
            @foreach ($projects as $project)
                @php($open = $project->tasks->where('status', '!=', 'done'))
                @php($late = $open->filter(fn ($t) => $t->due_date && $t->due_date->lt(today()))->count())
                <article class="project-card">
                    <header>
                        <p class="project-code" dir="ltr">{{ $project->code }}</p>
                        <h2><a href="{{ route('projects.show', $project) }}">{{ $project->name }}</a></h2>
                        <p class="muted">{{ $project->company?->name }}</p>
                    </header>
                    @include('projects.progress')
                    <dl class="mini-facts">
                        <div><dt>{{ __('crm.projects.tasks_open') }}</dt><dd>{{ $open->count() }}@if ($late) <span class="badge err">{{ trans_choice('crm.projects.late_tasks', $late, ['n' => $late]) }}</span>@endif</dd></div>
                        <div><dt>{{ __('crm.projects.due_date') }}</dt><dd>{{ $project->due_date?->format('d/m/Y') ?? '—' }}</dd></div>
                        <div><dt>{{ __('crm.projects.hours') }}</dt><dd dir="ltr">{{ rtrim(rtrim(number_format((float) $project->hours_spent, 2, ',', ' '), '0'), ',') ?: '0' }}@if ($project->budget_hours) / {{ rtrim(rtrim(number_format((float) $project->budget_hours, 2, ',', ' '), '0'), ',') }}@endif h</dd></div>
                    </dl>
                    <footer>
                        @include('projects.status')
                        @if ($project->manager)<span class="avatar small" title="{{ $project->manager->name }}">{{ \Illuminate\Support\Str::upper(mb_substr($project->manager->name, 0, 1)) }}</span>@endif
                    </footer>
                </article>
            @endforeach
        </div>
    @endif
    {{ $projects->links('pagination') }}
</x-layouts.app>
