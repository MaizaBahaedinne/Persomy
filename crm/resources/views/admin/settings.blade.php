<x-layouts.app :title="__('crm.nav.settings')">
    <form method="post" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="stack">
        @csrf @method('put')
        @foreach ($groups as $group => $fields)
            <fieldset class="panel" id="group-{{ $group }}">
                <legend>{{ __('settings.groups.' . $group) }}</legend>
                @if ($group === 'fiscal')<p class="alert warn">{{ __('settings.fiscal_help') }}</p>@endif
                <div class="grid-2">
                @foreach ($fields as $key => [$type])
                    @php($name = \App\Support\SettingsSchema::input($key))
                    @php($value = old($name, $values[$key] ?? ''))
                    @if ($type === 'checkbox')
                        <div class="check"><input type="hidden" name="{{ $name }}" value="0"><input id="{{ $name }}" name="{{ $name }}" type="checkbox" value="1" @checked($value === '1' || $value === true)><label for="{{ $name }}">{{ __('settings.' . $key) }}</label></div>
                    @else
                        <div @class(['field', 'span-2' => $type === 'textarea'])>
                            <label for="{{ $name }}">{{ __('settings.' . $key) }}</label>
                            @if ($type === 'textarea')
                                <textarea id="{{ $name }}" name="{{ $name }}" rows="3" @if (str_ends_with($key, '_ar')) dir="rtl" lang="ar" @endif>{{ $value }}</textarea>
                            @elseif ($type === 'currency')
                                <select id="{{ $name }}" name="{{ $name }}">@foreach ($currencies as $code => $label)<option value="{{ $code }}" @selected($value === $code)>{{ $code }} — {{ $label }}</option>@endforeach</select>
                            @else
                                <input id="{{ $name }}" name="{{ $name }}" value="{{ $value }}" type="{{ in_array($type, ['email', 'url'], true) ? $type : 'text' }}" @if (in_array($type, ['number', 'decimal'], true)) inputmode="decimal" @endif @if (in_array($type, ['email', 'url'], true) || str_starts_with($key, 'bank.')) dir="ltr" @endif>
                            @endif
                        </div>
                    @endif
                @endforeach
                </div>
                @if ($group === 'company')
                    <div class="from-site">
                        <p class="help">{{ __('crm.settings.from_site') }} @can('site.manage')<a href="{{ route('site.settings') }}">{{ __('crm.nav.site_settings') }}</a>@endcan</p>
                        <dl>
                            @foreach (\App\Support\SettingsSchema::FROM_SITE as $key => $siteKey)
                                <dt>{{ __('settings.' . $key) }}</dt><dd>{{ $values[$key] ?? '—' }}</dd>
                            @endforeach
                        </dl>
                    </div>
                    <div class="field">
                        <label for="logo">{{ __('settings.logo') }}</label>
                        @if ($logo)<p class="help">{{ __('settings.logo_current') }}</p>@endif
                        <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp">
                    </div>
                @endif
            </fieldset>
        @endforeach
        <p><button class="btn primary" type="submit">{{ __('crm.save') }}</button></p>
    </form>
</x-layouts.app>
