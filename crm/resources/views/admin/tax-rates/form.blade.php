<x-layouts.app :title="$rate->exists ? __('crm.tax.edit') : __('crm.tax.new')">
    <form method="post" action="{{ $rate->exists ? route('admin.tax-rates.update', $rate) : route('admin.tax-rates.store') }}" class="panel stack narrow">
        @csrf @if ($rate->exists) @method('put') @endif
        <div class="field"><label for="name">{{ __('crm.fields.name') }}</label><input id="name" name="name" value="{{ old('name', $rate->name) }}" required maxlength="100"></div>
        <div class="field"><label for="rate">{{ __('crm.tax.rate') }} (%)</label><input id="rate" name="rate" inputmode="decimal" dir="ltr" value="{{ old('rate', $rate->rate) }}" required></div>
        <div class="field"><label for="legal_mention">{{ __('crm.tax.mention') }}</label><textarea id="legal_mention" name="legal_mention" rows="3">{{ old('legal_mention', $rate->legal_mention) }}</textarea><p class="help">{{ __('crm.tax.mention_help') }}</p></div>
        <div class="field"><label for="sort_order">{{ __('crm.fields.order') }}</label><input id="sort_order" name="sort_order" type="number" value="{{ old('sort_order', $rate->sort_order ?? 0) }}"></div>
        <div class="check"><input type="hidden" name="is_default" value="0"><input id="is_default" name="is_default" type="checkbox" value="1" @checked(old('is_default', $rate->is_default))><label for="is_default">{{ __('crm.tax.default') }}</label></div>
        <div class="check"><input type="hidden" name="is_active" value="0"><input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $rate->is_active))><label for="is_active">{{ __('crm.fields.active') }}</label></div>
        <p><button class="btn primary" type="submit">{{ __('crm.save') }}</button> <a class="btn" href="{{ route('admin.tax-rates.index') }}">{{ __('crm.cancel') }}</a></p>
    </form>
</x-layouts.app>
