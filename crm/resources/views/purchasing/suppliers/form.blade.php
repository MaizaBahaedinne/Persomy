<x-layouts.app :title="$supplier->exists ? $supplier->name : __('crm.suppliers.new')">
    <form method="post" action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}" class="stack">
        @csrf @if ($supplier->exists) @method('put') @endif
        <fieldset class="panel">
            <legend>{{ __('crm.suppliers.identity') }}</legend>
            <div class="grid-2">
                <div class="field"><label for="name">{{ __('crm.suppliers.name') }}</label><input id="name" name="name" value="{{ old('name', $supplier->name) }}" required maxlength="150"></div>
                <div class="field"><label for="category">{{ __('crm.suppliers.category') }}</label>
                    <select id="category" name="category"><option value="">—</option>@foreach (\App\Models\Supplier::CATEGORIES as $c)<option value="{{ $c }}" @selected(old('category', $supplier->category) === $c)>{{ __('crm.suppliers.categories.' . $c) }}</option>@endforeach</select></div>
                <div class="field"><label for="tax_id">{{ __('crm.suppliers.tax_id') }}</label><input id="tax_id" name="tax_id" value="{{ old('tax_id', $supplier->tax_id) }}" maxlength="40" dir="ltr"></div>
                <div class="field"><label for="website">{{ __('crm.suppliers.website') }}</label><input id="website" name="website" type="url" value="{{ old('website', $supplier->website) }}" maxlength="190" dir="ltr" placeholder="https://"></div>
                <div class="field"><label for="contact_name">{{ __('crm.suppliers.contact') }}</label><input id="contact_name" name="contact_name" value="{{ old('contact_name', $supplier->contact_name) }}" maxlength="120"></div>
                <div class="field"><label for="email">{{ __('crm.suppliers.email') }}</label><input id="email" name="email" type="email" value="{{ old('email', $supplier->email) }}" maxlength="190" dir="ltr"></div>
                <div class="field"><label for="phone">{{ __('crm.suppliers.phone') }}</label><input id="phone" name="phone" value="{{ old('phone', $supplier->phone) }}" maxlength="40" dir="ltr"></div>
                <div class="field"><label for="city">{{ __('crm.suppliers.city') }}</label><input id="city" name="city" value="{{ old('city', $supplier->city) }}" maxlength="80"></div>
                <div class="field span-2"><label for="address">{{ __('crm.suppliers.address') }}</label><textarea id="address" name="address" rows="2" maxlength="1000">{{ old('address', $supplier->address) }}</textarea></div>
                <div class="field"><label for="country">{{ __('crm.suppliers.country') }}</label><input id="country" name="country" value="{{ old('country', $supplier->country) }}" required minlength="2" maxlength="2" dir="ltr"><p class="help">{{ __('crm.suppliers.country_help') }}</p></div>
            </div>
        </fieldset>
        <fieldset class="panel">
            <legend>{{ __('crm.suppliers.payment') }}</legend>
            <div class="grid-2">
                <div class="field"><label for="currency">{{ __('crm.companies.currency') }}</label>
                    <select id="currency" name="currency">@foreach ($currencies as $code)<option value="{{ $code }}" @selected(old('currency', $supplier->currency) === $code)>{{ $code }}</option>@endforeach</select></div>
                <div class="field"><label for="payment_terms_days">{{ __('crm.suppliers.terms_days') }}</label><input id="payment_terms_days" name="payment_terms_days" type="number" min="0" max="365" value="{{ old('payment_terms_days', $supplier->payment_terms_days) }}" dir="ltr"></div>
                <div class="field"><label for="bank_name">{{ __('crm.suppliers.bank') }}</label><input id="bank_name" name="bank_name" value="{{ old('bank_name', $supplier->bank_name) }}" maxlength="100"></div>
                <div class="field"><label for="rib">{{ __('crm.suppliers.rib') }}</label><input id="rib" name="rib" value="{{ old('rib', $supplier->rib) }}" maxlength="40" dir="ltr"></div>
                <div class="field"><label for="iban">{{ __('crm.suppliers.iban') }}</label><input id="iban" name="iban" value="{{ old('iban', $supplier->iban) }}" maxlength="40" dir="ltr"></div>
                <div class="check"><input id="withholding_tax" name="withholding_tax" type="checkbox" value="1" @checked(old('withholding_tax', $supplier->withholding_tax))><label for="withholding_tax">{{ __('crm.suppliers.withholding') }}</label></div>
                <p class="help span-2">{{ __('crm.suppliers.withholding_help') }}</p>
            </div>
        </fieldset>
        <fieldset class="panel">
            <legend>{{ __('crm.suppliers.other') }}</legend>
            <div class="field"><label for="notes">{{ __('crm.suppliers.notes') }}</label><textarea id="notes" name="notes" rows="3" maxlength="5000">{{ old('notes', $supplier->notes) }}</textarea></div>
            <div class="check"><input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $supplier->is_active))><label for="is_active">{{ __('crm.suppliers.active') }}</label></div>
        </fieldset>
        <p><button class="btn primary" type="submit">{{ __('crm.save') }}</button> <a class="btn" href="{{ $supplier->exists ? route('suppliers.show', $supplier) : route('suppliers.index') }}">{{ __('crm.cancel') }}</a></p>
    </form>
    @if ($supplier->exists)
        <form method="post" action="{{ route('suppliers.destroy', $supplier) }}" data-confirm="{{ __('crm.confirm') }}" class="danger-zone">@csrf @method('delete')
            <button class="btn danger" type="submit">{{ __('crm.suppliers.delete') }}</button><span class="help">{{ __('crm.suppliers.delete_help') }}</span></form>
    @endif
</x-layouts.app>
