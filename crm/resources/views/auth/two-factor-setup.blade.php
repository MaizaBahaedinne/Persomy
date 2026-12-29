<x-layouts.guest :title="__('crm.2fa.setup_title')">
    <h1>{{ __('crm.2fa.setup_title') }}</h1>
    @if ($required && !$enabled)<p class="alert warn">{{ __('crm.2fa.required') }}</p>@endif
    <ol class="steps-list">
        <li>{{ __('crm.2fa.step_app') }}</li>
        <li>{{ __('crm.2fa.step_scan') }}</li>
    </ol>
    <div class="qr">{!! $qr !!}</div>
    <p class="muted">{{ __('crm.2fa.manual') }} <code class="secret">{{ $secret }}</code></p>
    <form method="post" action="{{ route('two-factor.confirm') }}" class="stack">
        @csrf
        <div class="field"><label for="code">{{ __('crm.2fa.step_code') }}</label><input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus></div>
        <button class="btn primary" type="submit">{{ __('crm.2fa.enable') }}</button>
    </form>
    <form method="post" action="{{ route('logout') }}">@csrf<button class="link" type="submit">{{ __('crm.logout') }}</button></form>
</x-layouts.guest>
