<x-layouts.app :title="$user->exists ? __('crm.users.edit') : __('crm.users.new')">
    <form method="post" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="panel stack narrow">
        @csrf @if ($user->exists) @method('put') @endif
        <p class="alert warn">{{ $user->exists ? __('crm.users.shared_edit_help') : __('crm.users.shared_create_help') }}</p>
        <div class="field"><label for="name">{{ __('crm.fields.name') }}</label><input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="120"></div>
        <div class="field"><label for="email">{{ __('crm.fields.email') }}</label><input id="email" name="email" type="email" dir="ltr" value="{{ old('email', $user->email) }}" required maxlength="150"></div>
        <div class="field"><label for="locale">{{ __('crm.fields.locale') }}</label>
            <select id="locale" name="locale">@foreach ($locales as $code => $label)<option value="{{ $code }}" @selected(old('locale', $user->locale) === $code)>{{ $label }}</option>@endforeach</select>
        </div>
        <fieldset class="field">
            <legend>{{ __('crm.fields.roles') }}</legend>
            @php($current = old('roles', $user->exists ? $user->getRoleNames()->all() : []))
            @foreach ($roles as $key => $label)
                <div class="check"><input id="role-{{ $key }}" name="roles[]" type="checkbox" value="{{ $key }}" @checked(in_array($key, $current, true))><label for="role-{{ $key }}">{{ __('crm.roles.' . $key) }}</label></div>
            @endforeach
            <p class="help">{{ __('crm.users.roles_help') }}</p>
        </fieldset>
        <div class="field"><label for="password">{{ $user->exists ? __('crm.users.new_password_optional') : __('crm.fields.password') }}</label><input id="password" name="password" type="password" autocomplete="new-password" @required(!$user->exists)><p class="help">{{ __('crm.password.rules') }}</p></div>
        <div class="field"><label for="password_confirmation">{{ __('crm.fields.password_confirmation') }}</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"></div>
        <div class="check"><input type="hidden" name="is_active" value="0"><input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $user->is_active))><label for="is_active">{{ __('crm.users.crm_access') }}</label></div>
        <p><button class="btn primary" type="submit">{{ __('crm.save') }}</button> <a class="btn" href="{{ route('admin.users.index') }}">{{ __('crm.cancel') }}</a></p>
    </form>
    @if ($user->exists && $user->hasTwoFactorEnabled())
        <form method="post" action="{{ route('admin.users.reset-2fa', $user) }}" class="panel narrow" data-confirm="{{ __('crm.users.reset_2fa_confirm') }}">
            @csrf
            <p class="muted">{{ __('crm.users.reset_2fa_help') }}</p>
            <button class="btn danger" type="submit">{{ __('crm.users.reset_2fa') }}</button>
        </form>
    @endif
</x-layouts.app>
