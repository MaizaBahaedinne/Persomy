<x-layouts.app :title="$product->exists ? $product->name() : __('crm.products.new')">
    <form method="post" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" class="stack">
        @csrf @if ($product->exists) @method('put') @endif
        <fieldset class="panel">
            <legend>{{ __('crm.products.general') }}</legend>
            <div class="grid-2">
                <div class="field"><label for="type">{{ __('crm.products.type') }}</label>
                    <select id="type" name="type">@foreach (\App\Models\Product::TYPES as $t)<option value="{{ $t }}" @selected(old('type', $product->type) === $t)>{{ __('crm.products.types.' . $t) }}</option>@endforeach</select></div>
                <div class="field"><label for="sku">{{ __('crm.products.sku') }}</label><input id="sku" name="sku" value="{{ old('sku', $product->sku) }}" maxlength="40" dir="ltr"></div>
                <div class="field span-2"><label for="site_service_id">{{ __('crm.products.site_service') }}</label>
                    <select id="site_service_id" name="site_service_id"><option value="">{{ __('crm.products.no_site_service') }}</option>
                        @php($current = (int) old('site_service_id', $product->site_service_id))
                        @foreach ($siteServices as $s)
                            @if ($s['children'] === [])
                                <option value="{{ $s['id'] }}" @selected($current === $s['id'])>{{ $s['title'] }}</option>
                            @else
                                <optgroup label="{{ $s['title'] }}">
                                    <option value="{{ $s['id'] }}" @selected($current === $s['id'])>{{ $s['title'] }} — {{ __('crm.products.whole_service') }}</option>
                                    @foreach ($s['children'] as $c)<option value="{{ $c['id'] }}" @selected($current === $c['id'])>{{ $c['title'] }}</option>@endforeach
                                </optgroup>
                            @endif
                        @endforeach
                    </select>
                    <p class="help">{{ __('crm.products.site_service_help') }}</p></div>
            </div>
        </fieldset>
        <fieldset class="panel">
            <legend>{{ __('crm.products.texts') }}</legend>
            <p class="help">{{ __('crm.products.texts_help') }}</p>
            <div class="grid-3">
                @foreach (['fr' => 'Français', 'en' => 'English', 'ar' => 'العربية'] as $code => $label)
                    <div class="stack" @if ($code === 'ar') dir="rtl" @endif lang="{{ $code }}">
                        <div class="field"><label for="name_{{ $code }}">{{ __('crm.products.name') }} ({{ $label }})</label><input id="name_{{ $code }}" name="name_{{ $code }}" value="{{ old('name_' . $code, $product->{'name_' . $code}) }}" maxlength="200"></div>
                        <div class="field"><label for="description_{{ $code }}">{{ __('crm.products.description') }} ({{ $label }})</label><textarea id="description_{{ $code }}" name="description_{{ $code }}" rows="4" maxlength="5000">{{ old('description_' . $code, $product->{'description_' . $code}) }}</textarea></div>
                    </div>
                @endforeach
            </div>
        </fieldset>
        <fieldset class="panel">
            <legend>{{ __('crm.products.pricing') }}</legend>
            <div class="grid-2">
                <div class="field"><label for="price">{{ __('crm.products.price') }}</label><input id="price" name="price" inputmode="decimal" value="{{ old('price', $product->price ?? '0') }}" required dir="ltr"></div>
                <div class="field"><label for="unit">{{ __('crm.products.unit') }}</label>
                    <select id="unit" name="unit">@foreach (\App\Models\Product::UNITS as $u)<option value="{{ $u }}" @selected(old('unit', $product->unit) === $u)>{{ __('documents.units.' . $u) }}</option>@endforeach</select></div>
                <div class="field"><label for="tax_rate_id">{{ __('crm.products.tax') }}</label>
                    <select id="tax_rate_id" name="tax_rate_id"><option value="">—</option>@foreach ($taxRates as $r)<option value="{{ $r->id }}" @selected((int) old('tax_rate_id', $product->tax_rate_id) === $r->id)>{{ $r->name }}</option>@endforeach</select></div>
                <div class="field"><label for="purchase_price">{{ __('crm.products.purchase_price') }}</label><input id="purchase_price" name="purchase_price" inputmode="decimal" value="{{ old('purchase_price', $product->purchase_price) }}" dir="ltr"><p class="help">{{ __('crm.products.purchase_price_help') }}</p></div>
                <div class="check span-2"><input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $product->is_active))><label for="is_active">{{ __('crm.products.active') }}</label></div>
            </div>
        </fieldset>
        <p><button class="btn primary" type="submit">{{ __('crm.save') }}</button> <a class="btn" href="{{ route('products.index') }}">{{ __('crm.cancel') }}</a></p>
    </form>
</x-layouts.app>
