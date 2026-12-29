<x-layouts.guest :title="__('crm.portal.login_title')">
    <h1>{{ __('crm.portal.login_title') }}</h1>
    <form method="post" action="{{ route('portal.login') }}" class="stack">
        @csrf
        <div class="field">
            <label for="email">{{ __('crm.fields.email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" dir="ltr">
        </div>
        <div class="field">
            <label for="password">{{ __('crm.fields.password') }}</label>
            <input id="password" name="password" type="password" required autocomplete="current-password">
        </div>
        <div class="check"><input id="remember" name="remember" type="checkbox" value="1"><label for="remember">{{ __('crm.login.remember') }}</label></div>
        <button class="btn primary" type="submit">{{ __('crm.login.submit') }}</button>
        <p class="help">{{ __('crm.portal.login_help') }}</p>
    </form>
</x-layouts.guest>
