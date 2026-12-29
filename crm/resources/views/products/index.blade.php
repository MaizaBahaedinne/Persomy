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
                <th scope="col">{{ __('crm.products.name') }}</th><th scope="col">{{ __('crm.products.service') }}</th><th scope="col">{{ __('crm.products.sku') }}</th>
                <th scope="col">{{ __('crm.products.type') }}</th><th scope="col" class="num">{{ __('crm.products.price') }}</th>
                <th scope="col">{{ __('crm.products.tax') }}</th><th scope="col">{{ __('crm.products.state') }}</th>
            </tr></thead>
            <tbody>
            @forelse ($products as $p)
                <tr>
                    <td>
                        @can('products.edit')<a href="{{ route('products.edit', $p) }}">{{ $p->name() ?: '—' }}</a>@else{{ $p->name() ?: '—' }}@endcan
                        @if ($p->site_service_id)<span class="badge">{{ __('crm.products.from_site') }}</span>@endif
                    </td>
                    <td>{{ $p->site_service_id ? \App\Models\Site\Service::path($p->site_service_id, app()->getLocale()) : '—' }}</td>
                    <td dir="ltr">{{ $p->sku ?? '—' }}</td>
                    <td>{{ __('crm.products.types.' . $p->type) }}</td>
                    <td class="num">@if ((float) $p->price > 0){{ \App\Support\Money::format($p->price, \App\Models\Setting::get('company.currency', 'TND'), app()->getLocale()) }} / {{ __('documents.units.' . $p->unit) }}@else<span class="badge warn">{{ __('crm.products.no_price') }}</span>@endif</td>
                    <td>{{ $p->taxRate?->name ?? '—' }}</td>
                    <td><span @class(['badge', 'ok' => $p->is_active])>{{ $p->is_active ? __('crm.products.active') : __('crm.products.inactive') }}</span></td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">{{ __('crm.products.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $products->links('pagination') }}
</x-layouts.app>
