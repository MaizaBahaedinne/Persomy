<x-layouts.app :title="$company->exists ? $company->name : __('crm.companies.new')">
    <form method="post" action="{{ $company->exists ? route('companies.update', $company) : route('companies.store') }}" class="stack">
        @csrf @if ($company->exists) @method('put') @endif
        <fieldset class="panel">
            <legend>{{ __('crm.companies.identity') }}</legend>
            <div class="grid-2">
                <div class="field span-2"><label for="name">{{ __('crm.companies.name') }}</label><input id="name" name="name" value="{{ old('name', $company->name) }}" required maxlength="150"></div>
                <div class="field"><label for="type">{{ __('crm.companies.type') }}</label>
                    <select id="type" name="type">@foreach (\App\Models\Company::TYPES as $t)<option value="{{ $t }}" @selected(old('type', $company->type) === $t)>{{ __('crm.companies.types.' . $t) }}</option>@endforeach</select></div>
                <div class="field"><label for="status">{{ __('crm.companies.status') }}</label>
                    <select id="status" name="status">@foreach (\App\Models\Company::STATUSES as $s)<option value="{{ $s }}" @selected(old('status', $company->status) === $s)>{{ __('crm.companies.statuses.' . $s) }}</option>@endforeach</select></div>
                <div class="field"><label for="tax_id">{{ __('crm.companies.tax_id') }}</label><input id="tax_id" name="tax_id" value="{{ old('tax_id', $company->tax_id) }}" maxlength="40" dir="ltr"></div>
                <div class="field"><label for="owner_id">{{ __('crm.companies.owner') }}</label>
                    <select id="owner_id" name="owner_id"><option value="">—</option>@foreach ($owners as $id => $n)<option value="{{ $id }}" @selected((int) old('owner_id', $company->owner_id) === $id)>{{ $n }}</option>@endforeach</select></div>
                <div class="field"><label for="email">{{ __('crm.fields.email') }}</label><input id="email" name="email" type="email" value="{{ old('email', $company->email) }}" maxlength="150" dir="ltr"></div>
                <div class="field"><label for="phone">{{ __('crm.companies.phone') }}</label><input id="phone" name="phone" value="{{ old('phone', $company->phone) }}" maxlength="40" dir="ltr"></div>
                <div class="field span-2"><label for="website">{{ __('crm.companies.website') }}</label><input id="website" name="website" type="url" value="{{ old('website', $company->website) }}" maxlength="150" dir="ltr"></div>
            </div>
        </fieldset>
        <fieldset class="panel">
            <legend>{{ __('crm.companies.billing') }}</legend>
            <div class="grid-2">
                <div class="field span-2"><label for="address">{{ __('crm.companies.address') }}</label><textarea id="address" name="address" rows="2" maxlength="300">{{ old('address', $company->address) }}</textarea></div>
                <div class="field"><label for="city">{{ __('crm.companies.city') }}</label><input id="city" name="city" value="{{ old('city', $company->city) }}" maxlength="80"></div>
                <div class="field"><label for="postal_code">{{ __('crm.companies.postal_code') }}</label><input id="postal_code" name="postal_code" value="{{ old('postal_code', $company->postal_code) }}" maxlength="20" dir="ltr"></div>
                <div class="field"><label for="country">{{ __('crm.companies.country') }}</label><input id="country" name="country" value="{{ old('country', $company->country) }}" required maxlength="2" dir="ltr"></div>
                <div class="field"><label for="locale">{{ __('crm.companies.doc_locale') }}</label>
                    <select id="locale" name="locale">@foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)<option value="{{ $code }}" @selected(old('locale', $company->locale) === $code)>{{ $label }}</option>@endforeach</select></div>
                <div class="field"><label for="currency">{{ __('crm.companies.currency') }}</label>
                    <select id="currency" name="currency">@foreach ($currencies as $code)<option value="{{ $code }}" @selected(old('currency', $company->currency) === $code)>{{ $code }}</option>@endforeach</select></div>
                <div class="field"><label for="payment_terms_days">{{ __('crm.companies.payment_terms') }}</label><input id="payment_terms_days" name="payment_terms_days" type="number" min="0" max="365" value="{{ old('payment_terms_days', $company->payment_terms_days) }}"><p class="help">{{ __('crm.companies.payment_terms_help') }}</p></div>
                <div class="check span-2"><input type="hidden" name="withholding_tax" value="0"><input id="withholding_tax" name="withholding_tax" type="checkbox" value="1" @checked(old('withholding_tax', $company->withholding_tax))><label for="withholding_tax">{{ __('crm.companies.withholding') }}</label></div>
            </div>
        </fieldset>
        <fieldset class="panel">
            <legend>{{ __('crm.companies.notes') }}</legend>
            <label for="notes" class="sr-only">{{ __('crm.companies.notes') }}</label>
            <textarea id="notes" name="notes" rows="4" maxlength="5000">{{ old('notes', $company->notes) }}</textarea>
        </fieldset>
        <p><button class="btn primary" type="submit">{{ __('crm.save') }}</button> <a class="btn" href="{{ $company->exists ? route('companies.show', $company) : route('companies.index') }}">{{ __('crm.cancel') }}</a></p>
    </form>
</x-layouts.app>
