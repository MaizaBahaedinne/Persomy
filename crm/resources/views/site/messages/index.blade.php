<x-layouts.app :title="__('crm.nav.site_messages')">
    <div class="toolbar between">
        <nav class="tabs" aria-label="{{ __('site.status') }}">
            <a href="{{ route('site.messages.index') }}" @class(['on' => $status === null])>{{ __('crm.all') }} <span class="count">{{ $counts->sum() }}</span></a>
            @foreach (\App\Http\Controllers\Site\MessageController::STATUSES as $s)
                <a href="{{ route('site.messages.index', ['status' => $s]) }}" @class(['on' => $status === $s])>{{ __('site.messages.statuses.' . $s) }} <span class="count">{{ $counts[$s] ?? 0 }}</span></a>
            @endforeach
        </nav>
        <form method="post" action="{{ route('site.messages.purge') }}" data-confirm="{{ __('site.messages.purge_confirm', ['days' => $retention]) }}">@csrf<button class="btn" type="submit">{{ __('site.messages.purge', ['days' => $retention]) }}</button></form>
    </div>
    <p class="help">{{ __('site.messages.leads_help') }}</p>
    <div class="table-wrap">
        <table>
            <thead><tr>
                <th scope="col">{{ __('site.messages.received') }}</th><th scope="col">{{ __('site.messages.from') }}</th>
                <th scope="col">{{ __('site.messages.subject') }}</th><th scope="col">{{ __('site.status') }}</th>
            </tr></thead>
            <tbody>
            @forelse ($messages as $m)
                <tr>
                    <td dir="ltr">{{ $m->created_at?->format('d/m/Y H:i') }}</td>
                    <td><a href="{{ route('site.messages.show', $m->id) }}">{{ $m->name }}</a>@if ($m->company)<span class="muted"> · {{ $m->company }}</span>@endif<br><span class="muted small" dir="ltr">{{ $m->email }}</span></td>
                    <td>{{ \Illuminate\Support\Str::limit($m->subject ?: $m->message, 90) }}</td>
                    <td><span @class(['badge', 'warn' => $m->status === 'new', 'ok' => $m->status === 'done'])>{{ __('site.messages.statuses.' . $m->status) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">{{ __('site.messages.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $messages->links('pagination') }}
</x-layouts.app>
