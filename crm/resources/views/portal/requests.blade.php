<x-layouts.portal :title="__('crm.portal.requests')">
    <div class="toolbar between">
        <h1>{{ __('crm.portal.requests') }}</h1>
        <a class="btn primary" href="{{ route('portal.requests.create') }}"><x-icon name="mail" :size="18" /> {{ __('crm.portal.new_request') }}</a>
    </div>
    <p class="muted">{{ __('crm.portal.requests_intro') }}</p>
    <div class="table-wrap">
        <table>
            <thead><tr><th scope="col">{{ __('crm.requests.subject') }}</th><th scope="col">{{ __('crm.requests.category') }}</th><th scope="col">{{ __('crm.quotes.status') }}</th><th scope="col">{{ __('crm.requests.last_message') }}</th></tr></thead>
            <tbody>
            @forelse ($requests as $r)
                <tr>
                    <td><a href="{{ route('portal.requests.show', $r) }}">{{ $r->subject }}</a>@if ($r->hasUnreadReply()) <span class="badge info">{{ __('crm.portal.new_reply') }}</span>@endif
                        @if ($r->project)<span class="muted small d-block">{{ $r->project->name }}</span>@endif</td>
                    <td>{{ __('crm.requests.categories.' . $r->category) }}</td>
                    <td><span @class(['badge', $r->tone() => $r->tone() !== ''])>{{ __('crm.portal.request_statuses.' . $r->status) }}</span></td>
                    <td>{{ $r->last_message_at->format('d/m/Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">{{ __('crm.portal.requests_empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.portal>
