<x-layouts.app :title="__('crm.nav.products')">
    <div class="toolbar between">
        <form method="get" class="filters" role="search">
            <label for="q" class="sr-only">{{ __('crm.search') }}</label>
            <input id="q" name="q" value="{{ $q }}" placeholder="{{ __('crm.products.search_placeholder') }}" maxlength="100">
            @if ($tree !== [])
                <label for="service" class="sr-only">{{ __('crm.products.service') }}</label>
                <select id="service" name="service">
                    <option value="">{{ __('crm.products.all_services') }}</option>
                    @foreach ($tree as $s)<option value="{{ $s['id'] }}" @selected($service === $s['id'])>{{ $s['title'] }}</option>@endforeach
                </select>
            @endif
            <button class="btn" type="submit">{{ __('crm.filter') }}</button>
        </form>
        @can('products.edit')
            <div class="actions">
                <form method="post" action="{{ route('products.import-site') }}">@csrf<button class="btn" type="submit">{{ __('crm.products.import_site') }}</button></form>
                <a class="btn primary" href="{{ route('products.create') }}">{{ __('crm.products.new') }}</a>
            </div>
        @endcan
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr>
                <th scope="col">{{ __('crm.products.name') }}</th><th scope="col">{{ __('crm.products.sku') }}</th>
                <th scope="col">{{ __('crm.products.type') }}</th><th scope="col" class="num">{{ __('crm.products.price') }}</th>
                <th scope="col">{{ __('crm.products.tax') }}</th><th scope="col">{{ __('crm.products.state') }}</th>
            </tr></thead>
            @forelse ($groups as $g)
            <tbody class="tree-group">
                @if ($g['title'])<tr class="tree-head"><th scope="rowgroup" colspan="6">{{ $g['title'] }}</th></tr>@endif
                @foreach ($g['rows'] as ['product' => $p, 'depth' => $depth, 'label' => $label])
                <tr @class(['tree-root' => $depth === 0 && !$g['title'], 'tree-leaf' => $depth === 1])>
                    <td>
                        @if ($depth === 1)<span class="sub-item" aria-hidden="true">↳</span>@endif
                        @php($text = ($label ?? $p->name()) ?: '—')
                        @can('products.edit')<a href="{{ route('products.edit', $p) }}">{{ $text }}</a>@else{{ $text }}@endcan
                    </td>
                    <td dir="ltr">{{ $p->sku ?? '—' }}</td>
                    <td>{{ __('crm.products.types.' . $p->type) }}</td>
                    <td class="num">@if ((float) $p->price > 0){{ \App\Support\Money::format($p->price, \App\Models\Setting::get('company.currency', 'TND'), app()->getLocale()) }} / {{ __('documents.units.' . $p->unit) }}@else<span class="badge warn">{{ __('crm.products.no_price') }}</span>@endif</td>
                    <td>{{ $p->taxRate?->name ?? '—' }}</td>
                    <td><span @class(['badge', 'ok' => $p->is_active])>{{ $p->is_active ? __('crm.products.active') : __('crm.products.inactive') }}</span></td>
                </tr>
                @endforeach
            </tbody>
            @empty
            <tbody><tr><td colspan="6" class="muted">{{ __('crm.products.empty') }}</td></tr></tbody>
            @endforelse
        </table>
    </div>
    <p class="muted small">{{ trans_choice('crm.products.count', $count, ['n' => $count]) }}</p>
</x-layouts.app>
