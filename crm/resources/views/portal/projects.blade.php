<x-layouts.portal :title="__('crm.portal.projects')">
    <h1>{{ __('crm.portal.projects') }}</h1>
    <div class="table-wrap">
        <table>
            <thead><tr><th scope="col">{{ __('crm.projects.name') }}</th><th scope="col">{{ __('crm.quotes.status') }}</th><th scope="col">{{ __('crm.projects.start_date') }}</th><th scope="col">{{ __('crm.projects.due_date') }}</th><th scope="col">{{ __('crm.projects.progress') }}</th></tr></thead>
            <tbody>
            @forelse ($projects as $project)
                <tr>
                    <td><a href="{{ route('portal.projects.show', $project) }}">{{ $project->name }}</a></td>
                    <td><span @class(['badge', 'ok' => $project->status === 'completed', 'warn' => $project->status === 'on_hold'])>{{ __('crm.projects.statuses.' . $project->status) }}</span></td>
                    <td>{{ $project->start_date?->format('d/m/Y') ?? '—' }}</td>
                    <td>{{ $project->due_date?->format('d/m/Y') ?? '—' }}</td>
                    <td class="progress-inline">@include('projects.progress')</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">{{ __('crm.portal.no_projects') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.portal>
