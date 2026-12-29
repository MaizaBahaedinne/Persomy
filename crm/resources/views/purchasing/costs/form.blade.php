@php
    $preset = 'custom';
    foreach (\App\Models\RecurringCost::PRESETS as $key => [$count, $unit]) {
        if ((int) $cost->interval_count === $count && $cost->interval_unit === $unit) { $preset = $key; }
    }
    $preset = old('frequency', $preset);
@endphp
<x-layouts.app :title="$cost->exists ? $cost->label : __('crm.recurring_costs.new')">
    <form method="post" action="{{ $cost->exists ? route('recurring-costs.update', $cost) : route('recurring-costs.store') }}" class="stack">
        @csrf @if ($cost->exists) @method('put') @endif
        <fieldset class="panel">
            <legend>{{ __('crm.recurring_costs.what') }}</legend>
            <div class="grid-2">
                <div class="field span-2"><label for="label">{{ __('crm.recurring_costs.label') }}</label><input id="label" name="label" value="{{ old('label', $cost->label) }}" maxlength="200" required><p class="help">{{ __('crm.recurring_costs.label_help') }}</p></div>
                <div class="field"><label for="supplier_id">{{ __('crm.purchases.supplier') }}</label>
                    <select id="supplier_id" name="supplier_id" required><option value="">—</option>@foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected((int) old('supplier_id', $cost->supplier_id) === $s->id)>{{ $s->name }}</option>@endforeach</select></div>
                <div class="field"><label for="category">{{ __('crm.suppliers.category') }}</label>
                    <select id="category" name="category"><option value="">—</option>@foreach (\App\Models\Supplier::CATEGORIES as $c)<option value="{{ $c }}" @selected(old('category', $cost->category) === $c)>{{ __('crm.suppliers.categories.' . $c) }}</option>@endforeach</select></div>
                <div class="field"><label for="project_id">{{ __('crm.purchases.project') }}</label>
                    <select id="project_id" name="project_id"><option value="">{{ __('crm.purchases.no_project') }}</option>@foreach ($projects as $p)<option value="{{ $p->id }}" @selected((int) old('project_id', $cost->project_id) === $p->id)>{{ $p->code }} · {{ $p->name }}</option>@endforeach</select></div>
                <div class="field"><label for="currency">{{ __('crm.companies.currency') }}</label>
                    <select id="currency" name="currency">@foreach ($currencies as $code)<option value="{{ $code }}" @selected(old('currency', $cost->currency) === $code)>{{ $code }}</option>@endforeach</select></div>
                <div class="field"><label for="net_amount">{{ __('crm.recurring_costs.amount') }}</label><input id="net_amount" name="net_amount" value="{{ old('net_amount', $cost->net_amount) }}" inputmode="decimal" dir="ltr" required></div>
                <div class="field"><label for="tax_rate">{{ __('documents.vat') }} (%)</label><input id="tax_rate" name="tax_rate" value="{{ old('tax_rate', rtrim(rtrim((string) $cost->tax_rate, '0'), '.') ?: '0') }}" list="vat-rates" inputmode="decimal" dir="ltr" required>
                    <datalist id="vat-rates">@foreach ($rates as $r)<option value="{{ $r }}"></option>@endforeach</datalist></div>
            </div>
        </fieldset>
        <fieldset class="panel">
            <legend>{{ __('crm.recurring.schedule') }}</legend>
            <div class="grid-2">
                <div class="field"><label for="frequency">{{ __('crm.recurring.frequency') }}</label>
                    <select id="frequency" name="frequency" data-frequency>
                        @foreach ([...array_keys(\App\Models\RecurringCost::PRESETS), 'custom'] as $f)<option value="{{ $f }}" @selected($preset === $f)>{{ __('crm.recurring.frequencies.' . $f) }}</option>@endforeach
                    </select></div>
                <div class="field" data-custom-interval @if ($preset !== 'custom') hidden @endif>
                    <span class="label">{{ __('crm.recurring.every') }}</span>
                    <div class="inline-form">
                        <label for="interval_count" class="sr-only">{{ __('crm.recurring.interval_count') }}</label>
                        <input id="interval_count" name="interval_count" type="number" min="1" max="365" value="{{ old('interval_count', $cost->interval_count) }}" dir="ltr">
                        <label for="interval_unit" class="sr-only">{{ __('crm.recurring.interval_unit') }}</label>
                        <select id="interval_unit" name="interval_unit">@foreach (\App\Models\RecurringCost::UNITS as $u)<option value="{{ $u }}" @selected(old('interval_unit', $cost->interval_unit) === $u)>{{ __('crm.recurring.units.' . $u) }}</option>@endforeach</select>
                    </div></div>
                <div class="field"><label for="start_date">{{ __('crm.recurring_costs.start_date') }}</label><input id="start_date" name="start_date" type="date" value="{{ old('start_date', $cost->start_date?->format('Y-m-d')) }}" @if ($cost->occurrences > 0) disabled @else required @endif>
                    @if ($cost->occurrences > 0)<p class="help">{{ __('crm.recurring.start_locked') }}</p>@endif</div>
                <div class="field"><label for="end_date">{{ __('crm.recurring.end_date') }}</label><input id="end_date" name="end_date" type="date" value="{{ old('end_date', $cost->end_date?->format('Y-m-d')) }}"></div>
                <div class="field"><label for="max_occurrences">{{ __('crm.recurring.max_occurrences') }}</label><input id="max_occurrences" name="max_occurrences" type="number" min="1" max="1000" value="{{ old('max_occurrences', $cost->max_occurrences) }}" dir="ltr"></div>
            </div>
            @if ($cost->exists)<p class="help">{{ trans_choice('crm.recurring_costs.generated_count', $cost->occurrences, ['n' => $cost->occurrences]) }}</p>@endif
        </fieldset>
        <p><button class="btn primary" type="submit">{{ __('crm.save') }}</button> <a class="btn" href="{{ route('recurring-costs.index') }}">{{ __('crm.cancel') }}</a></p>
    </form>
    @if ($cost->exists && $cost->invoices()->doesntExist())
        <form method="post" action="{{ route('recurring-costs.destroy', $cost) }}" data-confirm="{{ __('crm.confirm') }}" class="danger-zone">@csrf @method('delete')<button class="btn danger" type="submit">{{ __('crm.delete') }}</button></form>
    @endif
</x-layouts.app>
