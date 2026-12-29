@php($type = $def['type'])
@php($title = $row ? ($type === 'pages' && \Illuminate\Support\Facades\Lang::has('site.page_names.' . $row->slug) ? __('site.page_names.' . $row->slug) : $row->label) : __('site.types.' . $type . '.new'))
@php($tr = $row->tr ?? [])
@php($live = $row ? \App\Site\ContentTypes::publicUrl($def, $row) : null)
<x-layouts.app :title="$title">
    <div class="toolbar between">
        <p><a href="{{ route('site.index', $type) }}">{{ app()->getLocale() === 'ar' ? '→' : '←' }} {{ __('site.types.' . $type . '.title') }}</a></p>
        @if ($live)<a class="btn" href="{{ $live }}" target="_blank" rel="noopener"><x-icon name="external" :size="16" /> {{ __('site.view_live') }}</a>@endif
    </div>
    <form method="post" action="{{ $row ? route('site.update', [$type, $row->id]) : route('site.store', $type) }}" enctype="multipart/form-data" class="stack">
        @csrf @if ($row) @method('put') @endif
        @if ($def['fields'] || $def['images'])
        <fieldset class="panel">
            <legend>{{ __('site.general') }}</legend>
            <div class="grid-2">
                @foreach ($def['fields'] as $name => $spec)
                    @php($value = old($name, $values->{$name} ?? ''))
                    @switch($spec[0])
                        @case('bool')
                            <div class="check"><input id="{{ $name }}" name="{{ $name }}" type="checkbox" value="1" @checked((bool) $value)><label for="{{ $name }}">{{ __('site.fields.' . $name) }}</label></div>
                            @break
                        @case('status')
                            <div class="field"><label for="{{ $name }}">{{ __('site.status') }}</label>
                                <select id="{{ $name }}" name="{{ $name }}"><option value="draft" @selected($value !== 'published')>{{ __('site.draft') }}</option><option value="published" @selected($value === 'published')>{{ __('site.published') }}</option></select></div>
                            @break
                        @case('select')
                            <div class="field"><label for="{{ $name }}">{{ __('site.fields.' . $name) }}</label>
                                <select id="{{ $name }}" name="{{ $name }}">
                                    @if ($spec[1] !== 'icons')<option value="">{{ __('site.none') }}</option>@endif
                                    @foreach ($options[$name] as $k => $label)@continue($row && $spec[1] === 'parent_services' && (int) $k === (int) $row->id)<option value="{{ $k }}" @selected((string) $value === (string) $k)>{{ $label }}</option>@endforeach
                                </select>
                                @if (\Illuminate\Support\Facades\Lang::has('site.help.' . $name))<p class="help">{{ __('site.help.' . $name) }}</p>@endif</div>
                            @break
                        @default
                            @php($inputType = ['sort' => 'number', 'url' => 'url', 'year' => 'number', 'date' => 'date', 'datetime' => 'datetime-local'][$spec[0]] ?? 'text')
                            @if ($spec[0] === 'datetime' && $value)@php($value = str_replace(' ', 'T', substr((string) $value, 0, 16)))@endif
                            @if ($spec[0] === 'date' && $value)@php($value = substr((string) $value, 0, 10))@endif
                            <div class="field"><label for="{{ $name }}">{{ __('site.fields.' . $name) }}</label>
                                <input id="{{ $name }}" name="{{ $name }}" type="{{ $inputType }}" value="{{ $value }}"
                                    @if ($spec[0] === 'text') maxlength="{{ $spec[1] }}" @endif
                                    @if ($spec[0] === 'sort') min="-9999" max="9999" @endif
                                    @if ($spec[0] === 'year') min="1900" max="{{ date('Y') }}" @endif
                                    @if (in_array($spec[0], ['slug', 'url', 'sort', 'year'], true)) dir="ltr" @endif
                                    @if ($spec[0] === 'slug') pattern="[a-z0-9]+(-[a-z0-9]+)*" maxlength="120" @endif>
                                @if (\Illuminate\Support\Facades\Lang::has('site.help.' . $name))<p class="help">{{ __('site.help.' . $name) }}</p>@endif
                            </div>
                    @endswitch
                @endforeach
                @foreach ($def['images'] as $col => $folder)
                    <div class="field span-2 image-field">
                        <label for="image_{{ $col }}">{{ __('site.fields.' . $col) }}</label>
                        @if ($row && $row->{$col})
                            <img class="thumb large" src="{{ route('site.upload', [$folder, $row->{$col}]) }}" alt="{{ __('site.current_image') }}">
                            <div class="check"><input id="remove_{{ $col }}" name="remove_{{ $col }}" type="checkbox" value="1"><label for="remove_{{ $col }}">{{ __('site.remove_image') }}</label></div>
                        @endif
                        <input id="image_{{ $col }}" name="image_{{ $col }}" type="file" accept="image/jpeg,image/png,image/webp">
                        <p class="help">{{ __('site.image_help', ['mb' => (int) (\App\Site\SiteUploader::maxBytes() / 1048576)]) }}</p>
                    </div>
                @endforeach
            </div>
        </fieldset>
        @endif

        <p class="help">{{ __('site.translations_help') }}@if (isset($def['tr']['content'])) {{ __('site.format_help') }}@endif</p>
        @foreach (\App\Site\ContentRepository::LOCALES as $loc)
            @php($filled = trim((string) ($tr[$loc][$def['main']] ?? '')) !== '')
            <details class="panel lang-panel" @if ($loc === 'fr' || $errors->any()) open @endif>
                <summary>{{ __('site.locale_names.' . $loc) }} <span @class(['badge', 'ok' => $filled])>{{ $filled ? __('site.translated') : __('site.not_translated') }}</span></summary>
                <div class="stack" lang="{{ $loc }}" dir="{{ $loc === 'ar' ? 'rtl' : 'ltr' }}">
                    @foreach ($def['tr'] as $field => $spec)
                        @php($v = old('tr.' . $loc . '.' . $field, $tr[$loc][$field] ?? ''))
                        <div class="field">
                            <label for="tr_{{ $loc }}_{{ $field }}">{{ __('site.fields.' . $field) }}@if ($field === $def['main']) <span class="muted">({{ __('site.main_field') }})</span>@endif</label>
                            @if ($spec[1] === 'textarea')
                                <textarea id="tr_{{ $loc }}_{{ $field }}" name="tr[{{ $loc }}][{{ $field }}]" rows="{{ $spec[2] ?? 3 }}" maxlength="{{ $spec[0] }}">{{ $v }}</textarea>
                            @else
                                <input id="tr_{{ $loc }}_{{ $field }}" name="tr[{{ $loc }}][{{ $field }}]" value="{{ $v }}" maxlength="{{ $spec[0] }}">
                            @endif
                            @if (\Illuminate\Support\Facades\Lang::has('site.help.' . $type . '.' . $field))<p class="help">{{ __('site.help.' . $type . '.' . $field) }}</p>@elseif (\Illuminate\Support\Facades\Lang::has('site.help.' . $field))<p class="help">{{ __('site.help.' . $field) }}</p>@endif
                        </div>
                    @endforeach
                </div>
            </details>
        @endforeach
        <p><button class="btn primary" type="submit">{{ __('crm.save') }}</button> <a class="btn" href="{{ route('site.index', $type) }}">{{ __('crm.cancel') }}</a></p>
    </form>
    @if ($row && !$def['fixed'])
        <form method="post" action="{{ route('site.destroy', [$type, $row->id]) }}" data-confirm="{{ __('site.confirm_delete') }}" class="danger-zone">
            @csrf @method('delete')
            <button class="btn danger" type="submit">{{ __('site.types.' . $type . '.delete') }}</button>
        </form>
    @endif
</x-layouts.app>
