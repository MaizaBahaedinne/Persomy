<x-layouts.portal :title="$r->subject">
    <p><a href="{{ route('portal.requests') }}">{{ app()->getLocale() === 'ar' ? '→' : '←' }} {{ __('crm.portal.requests') }}</a></p>
    <div class="toolbar between">
        <h1>{{ $r->subject }}</h1>
        <span @class(['badge', $r->tone() => $r->tone() !== ''])>{{ __('crm.portal.request_statuses.' . $r->status) }}</span>
    </div>
    <p class="muted">{{ __('crm.requests.categories.' . $r->category) }}@if ($r->project) · {{ $r->project->name }}@endif · {{ $r->created_at->format('d/m/Y') }}</p>
    <ol class="thread">
        @foreach ($r->messages as $m)
            <li @class(['msg', 'from-staff' => $m->author_type === 'staff'])>
                <p class="msg-head"><strong>{{ $m->author_type === 'staff' ? __('crm.portal.team') : ($m->account?->contact?->fullName() ?? __('crm.portal.you')) }}</strong> <span class="muted small">{{ $m->created_at->format('d/m/Y H:i') }}</span></p>
                <p class="pre">{{ $m->body }}</p>
            </li>
        @endforeach
    </ol>
    <form method="post" action="{{ route('portal.requests.reply', $r) }}" class="panel">
        @csrf
        <div class="field"><label for="body">{{ $r->status === 'closed' ? __('crm.portal.reopen') : __('crm.portal.reply') }}</label><textarea id="body" name="body" rows="4" maxlength="5000" required>{{ old('body') }}</textarea></div>
        <p><button class="btn primary" type="submit">{{ __('crm.requests.send') }}</button></p>
    </form>
    @if ($r->status !== 'closed')
        <form method="post" action="{{ route('portal.requests.close', $r) }}">@csrf<button class="btn" type="submit">{{ __('crm.portal.mark_resolved') }}</button></form>
    @endif
</x-layouts.portal>
