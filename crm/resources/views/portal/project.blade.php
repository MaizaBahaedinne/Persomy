<x-layouts.portal :title="$project->name">
    <p><a href="{{ route('portal.projects') }}">{{ app()->getLocale() === 'ar' ? '→' : '←' }} {{ __('crm.portal.projects') }}</a></p>
    <h1>{{ $project->name }}</h1>
    <section class="panel">
        <dl class="facts">
            <dt>{{ __('crm.quotes.status') }}</dt>
            <dd><span @class(['badge', 'ok' => $project->status === 'completed', 'warn' => $project->status === 'on_hold'])>{{ __('crm.projects.statuses.' . $project->status) }}</span></dd>
            @if ($project->start_date)<dt>{{ __('crm.projects.start_date') }}</dt><dd>{{ $project->start_date->format('d/m/Y') }}</dd>@endif
            @if ($project->due_date)<dt>{{ __('crm.projects.due_date') }}</dt><dd>{{ $project->due_date->format('d/m/Y') }}</dd>@endif
            <dt>{{ __('crm.projects.progress') }}</dt><dd class="progress-inline">@include('projects.progress')</dd>
        </dl>
        @if ($project->description)<p class="pre">{{ $project->description }}</p>@endif
    </section>
    <section class="panel">
        <h2>{{ __('crm.portal.milestones') }}</h2>
        @if ($project->milestones->isEmpty())
            <p class="muted">{{ __('crm.projects.no_milestones') }}</p>
        @else
            <ol class="milestones">
                @foreach ($project->milestones as $m)
                    <li>
                        <strong>{{ $m->title }}</strong>
                        @if ($m->completed_at)
                            <span class="badge ok">{{ __('crm.portal.milestone_done', ['date' => $m->completed_at->format('d/m/Y')]) }}</span>
                        @elseif ($m->due_date)
                            <span class="badge">{{ __('crm.portal.milestone_planned', ['date' => $m->due_date->format('d/m/Y')]) }}</span>
                        @else
                            <span class="badge">{{ __('crm.portal.milestone_upcoming') }}</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
</x-layouts.portal>
