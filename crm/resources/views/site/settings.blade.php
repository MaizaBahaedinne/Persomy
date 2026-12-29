<x-layouts.app :title="__('crm.nav.site_settings')">
    <p class="help">{{ __('site.settings.intro') }}</p>
    <form method="post" action="{{ route('site.settings.update') }}" class="stack">
        @csrf @method('put')
        @foreach (['identity' => ['site_name', 'default_locale', 'legal_name', 'founder_name', 'founding_date'], 'contact' => ['contact_email', 'contact_phone', 'contact_whatsapp', 'contact_recipient', 'address_paris', 'address_tunis', 'linkedin_url'], 'technical' => ['analytics_id', 'ai_crawlers', 'contact_retention_days']] as $group => $keys)
            <fieldset class="panel">
                <legend>{{ __('site.settings.groups.' . $group) }}</legend>
                <div class="grid-2">
                    @foreach ($keys as $key)
                        @php($type = $fields[$key])
                        @php($value = old($key, $values[$key] ?? ''))
                        <div @class(['field', 'span-2' => $type === 'textarea'])>
                            <label for="{{ $key }}">{{ __('site.settings.' . $key) }}</label>
                            @if ($type === 'textarea')
                                <textarea id="{{ $key }}" name="{{ $key }}" rows="3" maxlength="500">{{ $value }}</textarea>
                            @elseif ($type === 'locale')
                                <select id="{{ $key }}" name="{{ $key }}">@foreach (\App\Http\Controllers\Site\SettingController::LOCALES as $l)<option value="{{ $l }}" @selected($value === $l)>{{ __('site.locale_names.' . $l) }}</option>@endforeach</select>
                            @elseif ($type === 'ai_crawlers')
                                <select id="{{ $key }}" name="{{ $key }}">@foreach (\App\Http\Controllers\Site\SettingController::AI_MODES as $m)<option value="{{ $m }}" @selected($value === $m)>{{ __('site.settings.ai_modes.' . $m) }}</option>@endforeach</select>
                            @else
                                <input id="{{ $key }}" name="{{ $key }}" value="{{ $value }}" maxlength="500" type="{{ ['email' => 'email', 'url' => 'url', 'number' => 'number', 'year' => 'number'][$type] ?? 'text' }}" @if (in_array($type, ['email', 'url', 'number', 'year', 'ga_id'], true) || str_contains($key, 'phone') || str_contains($key, 'whatsapp')) dir="ltr" @endif>
                            @endif
                            @if (\Illuminate\Support\Facades\Lang::has('site.settings.help.' . $key))<p class="help">{{ __('site.settings.help.' . $key) }}</p>@endif
                        </div>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
        <p><button class="btn primary" type="submit">{{ __('crm.save') }}</button></p>
    </form>
</x-layouts.app>
