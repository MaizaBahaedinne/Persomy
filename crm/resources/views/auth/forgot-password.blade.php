<x-layouts.guest :title="__('crm.password.forgot_title')">
    <h1>{{ __('crm.password.forgot_title') }}</h1>
    <p class="muted">{{ __('crm.password.forgot_help') }}</p>
    <form method="post" action="{{ route('password.email') }}" class="stack">
        @csrf
        <div class="field"><label for="email">{{ __('crm.fields.email') }}</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus></div>
        <button class="btn primary" type="submit">{{ __('crm.password.send_link') }}</button>
        <p><a href="{{ route('login') }}">{{ __('crm.back') }}</a></p>
    </form>
</x-layouts.guest>
