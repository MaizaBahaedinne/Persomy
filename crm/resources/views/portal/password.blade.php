<x-layouts.guest :title="__('crm.portal.password_title')">
    <h1>{{ __('crm.portal.password_title') }}</h1>
    <form method="post" action="{{ route('portal.password.store') }}" class="stack">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="field">
            <label for="email">{{ __('crm.fields.email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="username" dir="ltr">
        </div>
        <div class="field">
            <label for="password">{{ __('crm.fields.new_password') }}</label>
            <input id="password" name="password" type="password" required autocomplete="new-password">
            <p class="help">{{ __('crm.password.rules') }}</p>
        </div>
        <div class="field">
            <label for="password_confirmation">{{ __('crm.fields.password_confirmation') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
        </div>
        <button class="btn primary" type="submit">{{ __('crm.password.reset_submit') }}</button>
    </form>
</x-layouts.guest>
