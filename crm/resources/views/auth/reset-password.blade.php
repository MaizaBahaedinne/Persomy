<x-layouts.guest :title="__('crm.password.reset_title')">
    <h1>{{ __('crm.password.reset_title') }}</h1>
    <form method="post" action="{{ route('password.update') }}" class="stack">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="field"><label for="email">{{ __('crm.fields.email') }}</label><input id="email" name="email" type="email" value="{{ old('email', $email) }}" required></div>
        <div class="field"><label for="password">{{ __('crm.fields.new_password') }}</label><input id="password" name="password" type="password" required autocomplete="new-password"><p class="help">{{ __('crm.password.rules') }}</p></div>
        <div class="field"><label for="password_confirmation">{{ __('crm.fields.password_confirmation') }}</label><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"></div>
        <button class="btn primary" type="submit">{{ __('crm.password.reset_submit') }}</button>
    </form>
</x-layouts.guest>
