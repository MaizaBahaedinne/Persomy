<x-layouts.app :title="$r->subject">
    <p class="muted"><a href="{{ route('requests.index') }}">{{ app()->getLocale() === 'ar' ? '→' : '←' }} {{ __('crm.nav.requests') }}</a></p>
    <section class="panel">
        <div class="panel-head">
            <h2>{{ $r->subject }}</h2>
            <span @class(['badge', $r->tone() => $r->tone() !== ''])>{{ __('crm.requests.statuses.' . $r->status) }}</span>
        </div>
        <dl class="facts">
            <dt>{{ __('crm.requests.client') }}</dt><dd>@if ($r->company)<a href="{{ route('companies.show', $r->company) }}">{{ $r->company->name }}</a>@endif @if ($r->contact)· {{ $r->contact->fullName() }}@if ($r->contact->email) · <span dir="ltr">{{ $r->contact->email }}</span>@endif @endif</dd>
            <dt>{{ __('crm.requests.category') }}</dt><dd>{{ __('crm.requests.categories.' . $r->category) }}</dd>
            @if ($r->project)<dt>{{ __('crm.requests.project') }}</dt><dd><a href="{{ route('projects.show', $r->project) }}">{{ $r->project->code }} · {{ $r->project->name }}</a></dd>@endif
            <dt>{{ __('crm.requests.created') }}</dt><dd>{{ $r->created_at->format('d/m/Y H:i') }}</dd>
        </dl>
    </section>
    <ol class="thread">
        @foreach ($r->messages as $m)
            <li @class(['msg', 'from-staff' => $m->author_type === 'staff'])>
                <p class="msg-head"><strong>{{ $m->author_type === 'staff' ? ($m->user?->name ?? 'Persomy') : ($m->account?->contact?->fullName() ?? __('crm.requests.client')) }}</strong> <span class="muted small">{{ $m->created_at->format('d/m/Y H:i') }}</span></p>
                <p class="pre">{{ $m->body }}</p>
            </li>
        @endforeach
    </ol>
    <form method="post" action="{{ route('requests.reply', $r) }}" class="panel">
        @csrf
        <div class="field"><label for="body">{{ __('crm.requests.your_reply') }}</label><textarea id="body" name="body" rows="5" maxlength="5000" required>{{ old('body') }}</textarea>
            <p class="help">{{ __('crm.requests.reply_help') }}</p></div>
        <div class="toolbar">
            <label for="status" class="sr-only">{{ __('crm.quotes.status') }}</label>
            <select id="status" name="status">
                @foreach (['answered', 'in_progress', 'closed'] as $s)<option value="{{ $s }}" @selected(old('status', 'answered') === $s)>{{ __('crm.requests.reply_as.' . $s) }}</option>@endforeach
            </select>
            <button class="btn primary" type="submit">{{ __('crm.requests.send') }}</button>
        </div>
    </form>
    @if ($r->status !== 'closed')
        <form method="post" action="{{ route('requests.status', $r) }}">@csrf<input type="hidden" name="status" value="closed"><button class="btn" type="submit">{{ __('crm.requests.close') }}</button></form>
    @endif
</x-layouts.app>
