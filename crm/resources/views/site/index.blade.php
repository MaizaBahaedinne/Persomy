@php($type = $def['type'])
@php($imageCol = array_key_first($def['images']))
<x-layouts.app :title="__('site.types.' . $type . '.title')">
    @include('site.tabs')
    <div class="toolbar between">
        @if ($def['publish'] !== null && !$def['fixed'])
            <form method="get" class="filters">
                <label for="status" class="sr-only">{{ __('site.status') }}</label>
                <select id="status" name="status">
                    <option value="">{{ __('crm.all') }}</option>
                    <option value="published" @selected($status === 'published')>{{ __($def['publish'] === 'status' ? 'site.published' : 'site.active') }}</option>
                    <option value="draft" @selected($status === 'draft')>{{ __($def['publish'] === 'status' ? 'site.draft' : 'site.inactive') }}</option>
                </select>
                <button class="btn" type="submit">{{ __('crm.filter') }}</button>
            </form>
        @else
            <p class="muted">{{ __('site.types.' . $type . '.intro') }}</p>
        @endif
        @if (!$def['fixed'])<a class="btn primary" href="{{ route('site.create', $type) }}">{{ __('site.types.' . $type . '.new') }}</a>@endif
    </div>
    <p class="help">{{ __('site.live_notice') }}</p>
    <div class="table-wrap">
        <table>
            <thead><tr>
                @if ($imageCol)<th scope="col"><span class="sr-only">{{ __('site.image') }}</span></th>@endif
                <th scope="col">{{ __('site.fields.' . $def['main']) }}</th>
                @if (isset($def['fields']['slug']))<th scope="col">{{ __('site.fields.slug') }}</th>@endif
                <th scope="col">{{ __('site.languages') }}</th>
                @if ($def['publish'] !== null)<th scope="col">{{ __('site.status') }}</th>@endif
                <th scope="col"><span class="sr-only">{{ __('crm.actions') }}</span></th>
            </tr></thead>
            <tbody>
            @forelse ($rows as $row)
                @php($label = $type === 'pages' && \Illuminate\Support\Facades\Lang::has('site.page_names.' . $row->slug) ? __('site.page_names.' . $row->slug) : $row->label)
                @php($live = \App\Site\ContentTypes::publicUrl($def, $row))
                <tr>
                    @if ($imageCol)
                        <td class="thumb-cell">@if ($row->{$imageCol})<img class="thumb" src="{{ route('site.upload', [$def['images'][$imageCol], $row->{$imageCol}]) }}" alt="" loading="lazy">@endif</td>
                    @endif
                    <td>
                        @if (!empty($row->parent_id))<span class="sub-item" aria-hidden="true">↳</span><span class="sr-only">{{ __('site.subservice') }} :</span>@endif
                        <a href="{{ route('site.edit', [$type, $row->id]) }}">{{ $label }}</a>
                        @if ($type === 'pages' && $label !== $row->label)<span class="muted small">· {{ $row->label }}</span>@endif
                        @if (!empty($row->is_demo))<span class="badge warn">{{ __('site.fields.is_demo') }}</span>@endif
                        @if (!empty($row->featured))<span class="badge">{{ __('site.fields.featured') }}</span>@endif
                    </td>
                    @if (isset($def['fields']['slug']))<td dir="ltr" class="muted">{{ $row->slug }}</td>@endif
                    <td>
                        @foreach (\App\Site\ContentRepository::LOCALES as $loc)
                            <span @class(['badge', 'ok' => in_array($loc, $row->locales, true)]) title="{{ in_array($loc, $row->locales, true) ? __('site.translated') : __('site.not_translated') }}">{{ strtoupper($loc) }}</span>
                        @endforeach
                    </td>
                    @if ($def['publish'] !== null)
                        @php($on = \App\Site\ContentRepository::isPublished($def, $row))
                        <td><span @class(['badge', 'ok' => $on])>{{ $on ? __($def['publish'] === 'status' ? 'site.published' : 'site.active') : __($def['publish'] === 'status' ? 'site.draft' : 'site.inactive') }}</span></td>
                    @endif
                    <td>
                        <div class="actions">
                            @if ($live)<a class="btn small" href="{{ $live }}" target="_blank" rel="noopener">{{ __('site.view_live') }}</a>@endif
                            @if ($def['publish'] !== null && !$def['fixed'])
                                <form method="post" action="{{ route('site.toggle', [$type, $row->id]) }}">@csrf<button class="btn small" type="submit">{{ \App\Site\ContentRepository::isPublished($def, $row) ? __('site.unpublish') : __('site.publish') }}</button></form>
                            @endif
                            <a class="btn small" href="{{ route('site.edit', [$type, $row->id]) }}">{{ __('crm.edit') }}</a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">{{ __('site.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>
