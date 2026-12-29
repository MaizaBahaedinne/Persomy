<x-layouts.guest :title="__('crm.2fa.title')">
    <h1>{{ __('crm.2fa.title') }}</h1>
    <p class="muted">{{ __('crm.2fa.challenge_help') }}</p>
    <form method="post" action="{{ route('two-factor.challenge') }}" class="stack">
        @csrf
        <div class="field"><label for="code">{{ __('crm.2fa.code') }}</label><input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus></div>
        <details>
            <summary>{{ __('crm.2fa.use_recovery') }}</summary>
            <div class="field"><label for="recovery_code">{{ __('crm.2fa.recovery_code') }}</label><input id="recovery_code" name="recovery_code" type="text" autocomplete="off"></div>
        </details>
        <button class="btn primary" type="submit">{{ __('crm.2fa.verify') }}</button>
    </form>
    <form method="post" action="{{ route('logout') }}">@csrf<button class="link" type="submit">{{ __('crm.logout') }}</button></form>
</x-layouts.guest>
