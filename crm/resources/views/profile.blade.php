<x-layouts.app :title="__('crm.profile.title')">
    <div class="cols">
        <section class="panel">
            <h2>{{ __('crm.profile.info') }}</h2>
            <p class="help">{{ __('crm.profile.shared_help') }}</p>
            <form method="post" action="{{ route('profile.update') }}" class="stack">
                @csrf @method('put')
                <div class="field"><label for="name">{{ __('crm.fields.name') }}</label><input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="120"></div>
                <div class="field"><label for="locale">{{ __('crm.fields.locale') }}</label>
                    <select id="locale" name="locale">@foreach ($locales as $code => $label)<option value="{{ $code }}" @selected(old('locale', $user->locale) === $code)>{{ $label }}</option>@endforeach</select>
                </div>
                <button class="btn primary" type="submit">{{ __('crm.save') }}</button>
            </form>
        </section>
        <section class="panel">
            <h2>{{ __('crm.profile.password') }}</h2>
            <form method="post" action="{{ route('profile.password') }}" class="stack">
                @csrf @method('put')
                <div class="field"><label for="current_password">{{ __('crm.fields.current_password') }}</label><input id="current_password" name="current_password" type="password" required autocomplete="current-password"></div>
                <div class="field"><label for="password">{{ __('crm.fields.new_password') }}</label><input id="password" name="password" type="password" required autocomplete="new-password"><p class="help">{{ __('crm.password.rules') }}</p></div>
                <div class="field"><label for="password_confirmation">{{ __('crm.fields.password_confirmation') }}</label><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"></div>
                <button class="btn primary" type="submit">{{ __('crm.save') }}</button>
            </form>
        </section>
        <section class="panel" id="security">
            <h2>{{ __('crm.2fa.title') }}</h2>
            <p>{{ $user->hasTwoFactorEnabled() ? __('crm.2fa.status_on') : __('crm.2fa.status_off') }}</p>
            @unless ($user->hasTwoFactorEnabled())<a class="btn" href="{{ route('two-factor.setup') }}">{{ __('crm.2fa.enable') }}</a>@endunless
        </section>
    </div>
</x-layouts.app>
