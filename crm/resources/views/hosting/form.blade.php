<x-layouts.app :title="$site->domain">
    <form method="post" action="{{ route('hosting.update', $site) }}" class="stack">
        @csrf @method('put')
        <fieldset class="panel">
            <legend>{{ __('crm.hosting.site') }}</legend>
            <dl class="facts">
                <dt>{{ __('crm.hosting.domain') }}</dt><dd dir="ltr"><a href="https://{{ $site->domain }}" target="_blank" rel="noopener noreferrer">{{ $site->domain }}</a></dd>
                <dt>{{ __('crm.hosting.package') }}</dt><dd dir="ltr">{{ $site->package ?? '—' }} · {{ $site->panel_user ?? '—' }} · {{ $site->state ?? '—' }}</dd>
                <dt>{{ __('crm.hosting.ssl') }}</dt><dd>{{ $site->ssl_expires_at?->format('d/m/Y') ?? '—' }}@if ($site->ssl_issuer) · {{ $site->ssl_issuer }}@endif @if ($site->ssl_error) · {{ \Illuminate\Support\Facades\Lang::has('crm.hosting.ssl_errors.' . $site->ssl_error) ? __('crm.hosting.ssl_errors.' . $site->ssl_error) : $site->ssl_error }}@endif</dd>
            </dl>
        </fieldset>
        <fieldset class="panel">
            <legend>{{ __('crm.hosting.billing') }}</legend>
            <div class="grid-2">
                <div class="field"><label for="company_id">{{ __('crm.hosting.client') }}</label>
                    <select id="company_id" name="company_id"><option value="">—</option>@foreach ($companies as $c)<option value="{{ $c->id }}" @selected((int) old('company_id', $site->company_id) === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                <div class="field"><label for="billing">{{ __('crm.hosting.billing_mode') }}</label>
                    <select id="billing" name="billing">@foreach (\App\Models\HostedSite::BILLING as $b)<option value="{{ $b }}" @selected(old('billing', $site->billing) === $b)>{{ __('crm.hosting.modes.' . $b) }}</option>@endforeach</select>
                    <p class="help">{{ __('crm.hosting.billing_help') }}</p></div>
                <div class="field span-2"><label for="recurring_invoice_id">{{ __('crm.hosting.subscription') }}</label>
                    <select id="recurring_invoice_id" name="recurring_invoice_id"><option value="">—</option>
                        @foreach ($subscriptions as $r)<option value="{{ $r->id }}" @selected((int) old('recurring_invoice_id', $site->recurring_invoice_id) === $r->id)>{{ $r->company?->name }} — {{ $r->title ?: '#' . $r->id }} ({{ $r->frequencyLabel() }})@unless ($r->is_active) · {{ __('crm.recurring.states.paused') }}@endunless</option>@endforeach
                    </select>
                    <p class="help">{{ __('crm.hosting.subscription_help') }}</p></div>
                <div class="field span-2"><label for="notes">{{ __('crm.hosting.notes') }}</label><textarea id="notes" name="notes" rows="3" maxlength="2000">{{ old('notes', $site->notes) }}</textarea></div>
            </div>
        </fieldset>
        <p><button class="btn primary" type="submit">{{ __('crm.save') }}</button> <a class="btn" href="{{ route('hosting.index') }}">{{ __('crm.cancel') }}</a></p>
    </form>
</x-layouts.app>
