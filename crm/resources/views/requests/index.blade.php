<x-layouts.app :title="__('crm.nav.requests')">
    <div class="toolbar between">
        <nav class="tabs" aria-label="{{ __('crm.quotes.status') }}">
            <a href="{{ route('requests.index') }}" @class(['on' => $status === null])>{{ __('crm.requests.not_closed') }} <span class="count">{{ $counts->except('closed')->sum() }}</span></a>
            @foreach (\App\Models\ClientRequest::STATUSES as $s)
                <a href="{{ route('requests.index', ['status' => $s]) }}" @class(['on' => $status === $s])>{{ __('crm.requests.statuses.' . $s) }} <span class="count">{{ $counts[$s] ?? 0 }}</span></a>
            @endforeach
        </nav>
    </div>
    <p class="help">{{ __('crm.requests.intro') }}</p>
    <div class="table-wrap">
        <table>
            <thead><tr>
                <th scope="col">{{ __('crm.requests.subject') }}</th><th scope="col">{{ __('crm.requests.client') }}</th>
                <th scope="col">{{ __('crm.requests.category') }}</th><th scope="col">{{ __('crm.quotes.status') }}</th><th scope="col">{{ __('crm.requests.last_message') }}</th>
            </tr></thead>
            <tbody>
            @forelse ($requests as $r)
                <tr>
                    <td><a href="{{ route('requests.show', $r) }}">{{ $r->subject }}</a>@if ($r->project)<span class="muted small d-block">{{ $r->project->code }} · {{ $r->project->name }}</span>@endif</td>
                    <td>{{ $r->company?->name }}@if ($r->contact)<span class="muted small d-block">{{ $r->contact->fullName() }}</span>@endif</td>
                    <td>{{ __('crm.requests.categories.' . $r->category) }}</td>
                    <td><span @class(['badge', $r->tone() => $r->tone() !== ''])>{{ __('crm.requests.statuses.' . $r->status) }}</span></td>
                    <td>{{ $r->last_message_at->format('d/m/Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">{{ __('crm.requests.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $requests->links() }}
</x-layouts.app>
