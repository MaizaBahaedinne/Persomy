@php
    $lines = old('lines', array_map(fn ($l) => [
        'kind' => $l['kind'] ?? 'item', 'product_id' => $l['product_id'] ?? null, 'description' => $l['description'] ?? '',
        'quantity' => isset($l['quantity']) ? rtrim(rtrim((string) $l['quantity'], '0'), '.') : null, 'unit' => $l['unit'] ?? null,
        'unit_price' => $l['unit_price'] ?? null, 'discount_percent' => isset($l['discount_percent']) ? rtrim(rtrim((string) $l['discount_percent'], '0'), '.') : null,
        'tax_rate_id' => $l['tax_rate_id'] ?? null,
    ], $model->lines ?? []));
    for ($k = 0; $k < 3; $k++) { $lines[] = ['tax_rate_id' => $defaultTax]; }
    $preset = 'custom';
    foreach (\App\Models\RecurringInvoice::PRESETS as $key => [$count, $unit]) {
        if ((int) $model->interval_count === $count && $model->interval_unit === $unit) { $preset = $key; }
    }
    $preset = old('frequency', $preset);
    $started = $model->exists && $model->occurrences > 0;
@endphp
<x-layouts.app :title="$model->exists ? __('crm.recurring.edit') : __('crm.recurring.new')">
    <form method="post" action="{{ $model->exists ? route('recurring.update', $model) : route('recurring.store') }}" class="stack" data-quote-form>
        @csrf @if ($model->exists) @method('put') @endif
        <fieldset class="panel">
            <legend>{{ __('crm.quotes.header') }}</legend>
            <div class="grid-2">
                <div class="field"><label for="company_id">{{ __('crm.quotes.client') }}</label>
                    <select id="company_id" name="company_id" required><option value="">—</option>
                        @foreach ($companies as $c)<option value="{{ $c->id }}" @selected((int) old('company_id', $model->company_id) === $c->id)>{{ $c->name }}</option>@endforeach
                    </select></div>
                <div class="field"><label for="contact_id">{{ __('crm.quotes.contact') }}</label>
                    <select id="contact_id" name="contact_id"><option value="">—</option>
                        @foreach ($contacts as $companyName => $group)
                            <optgroup label="{{ $companyName }}">@foreach ($group as $ct)<option value="{{ $ct->id }}" @selected((int) old('contact_id', $model->contact_id) === $ct->id)>{{ $ct->fullName() }}</option>@endforeach</optgroup>
                        @endforeach
                    </select></div>
                <div class="field span-2"><label for="title">{{ __('crm.quotes.subject') }}</label><input id="title" name="title" value="{{ old('title', $model->title) }}" maxlength="200">
                    <p class="help">{{ __('crm.recurring.placeholders_help') }}</p></div>
                <div class="field"><label for="locale">{{ __('crm.quotes.locale') }}</label>
                    <select id="locale" name="locale">@foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)<option value="{{ $code }}" @selected(old('locale', $model->locale) === $code)>{{ $label }}</option>@endforeach</select></div>
                <div class="field"><label for="currency">{{ __('crm.companies.currency') }}</label>
                    <select id="currency" name="currency" data-field="currency">@foreach ($currencies as $code)<option value="{{ $code }}" @selected(old('currency', $model->currency) === $code)>{{ $code }}</option>@endforeach</select></div>
            </div>
        </fieldset>

        <fieldset class="panel">
            <legend>{{ __('crm.recurring.schedule') }}</legend>
            <div class="grid-2">
                <div class="field"><label for="frequency">{{ __('crm.recurring.frequency') }}</label>
                    <select id="frequency" name="frequency" data-frequency>
                        @foreach (array_keys(\App\Models\RecurringInvoice::PRESETS) as $key)<option value="{{ $key }}" @selected($preset === $key)>{{ __('crm.recurring.frequencies.' . $key) }}</option>@endforeach
                        <option value="custom" @selected($preset === 'custom')>{{ __('crm.recurring.frequencies.custom') }}</option>
                    </select></div>
                <div class="field" data-custom-interval @if ($preset !== 'custom') hidden @endif>
                    <span class="label" id="every-label">{{ __('crm.recurring.every') }}</span>
                    <div class="inline-fields" role="group" aria-labelledby="every-label">
                        <label for="interval_count" class="sr-only">{{ __('crm.recurring.interval_count') }}</label>
                        <input id="interval_count" name="interval_count" type="number" min="1" max="365" value="{{ old('interval_count', $model->interval_count) }}" dir="ltr">
                        <label for="interval_unit" class="sr-only">{{ __('crm.recurring.interval_unit') }}</label>
                        <select id="interval_unit" name="interval_unit">@foreach (\App\Models\RecurringInvoice::UNITS as $u)<option value="{{ $u }}" @selected(old('interval_unit', $model->interval_unit) === $u)>{{ __('crm.recurring.units.' . $u) }}</option>@endforeach</select>
                    </div></div>
                <div class="field"><label for="start_date">{{ __('crm.recurring.start_date') }}</label>
                    <input id="start_date" name="start_date" type="date" value="{{ old('start_date', $model->start_date?->format('Y-m-d')) }}" @if ($started) disabled @else required min="{{ $model->exists ? '' : today()->format('Y-m-d') }}" @endif>
                    <p class="help">{{ $started ? __('crm.recurring.start_locked') : __('crm.recurring.start_help') }}</p></div>
                <div class="field"><label for="end_date">{{ __('crm.recurring.end_date') }}</label><input id="end_date" name="end_date" type="date" value="{{ old('end_date', $model->end_date?->format('Y-m-d')) }}"></div>
                <div class="field"><label for="max_occurrences">{{ __('crm.recurring.max_occurrences') }}</label><input id="max_occurrences" name="max_occurrences" type="number" min="1" max="1000" value="{{ old('max_occurrences', $model->max_occurrences) }}" dir="ltr"><p class="help">{{ __('crm.recurring.end_help') }}</p></div>
            </div>
        </fieldset>

        <fieldset class="panel">
            <legend>{{ __('crm.quotes.lines') }}</legend>
            <div class="table-wrap">
                <table class="qlines">
                    <thead><tr>
                        <th scope="col">{{ __('crm.quotes.line_kind') }}</th><th scope="col">{{ __('documents.description') }}</th>
                        <th scope="col">{{ __('documents.quantity') }}</th><th scope="col">{{ __('documents.unit_price') }}</th>
                        <th scope="col">{{ __('documents.discount') }} %</th><th scope="col">{{ __('documents.vat') }}</th>
                        <th scope="col" class="num">{{ __('documents.total_ht') }}</th><th scope="col"><span class="sr-only">{{ __('crm.actions') }}</span></th>
                    </tr></thead>
                    <tbody data-lines>
                        @foreach (array_values($lines) as $i => $line)
                            @include('quotes.line', ['i' => $i, 'line' => $line, 'docLocale' => $model->locale])
                        @endforeach
                    </tbody>
                </table>
            </div>
            <template data-line-template>@include('quotes.line', ['i' => '__i__', 'line' => ['tax_rate_id' => $defaultTax], 'docLocale' => $model->locale])</template>
            <script type="application/json" data-catalog>@json($catalog)</script>
            <p class="actions"><button type="button" class="btn" data-add-line hidden>{{ __('crm.quotes.add_line') }}</button>
                <span class="muted">{{ __('crm.quotes.lines_help') }}</span></p>
            <div class="grid-2">
                <div class="field"><label for="discount_percent">{{ __('crm.quotes.global_discount') }}</label><input id="discount_percent" name="discount_percent" value="{{ old('discount_percent', rtrim(rtrim((string) $model->discount_percent, '0'), '.') ?: '0') }}" inputmode="decimal" dir="ltr" data-field="global-discount"></div>
                <p class="estimate" aria-live="polite"><span class="muted">{{ __('crm.quotes.estimate') }}</span> <strong data-estimate dir="ltr">—</strong></p>
            </div>
        </fieldset>

        <fieldset class="panel">
            <legend>{{ __('crm.quotes.texts') }}</legend>
            <div class="field"><label for="notes">{{ __('crm.quotes.notes') }}</label><textarea id="notes" name="notes" rows="3" maxlength="5000">{{ old('notes', $model->notes) }}</textarea></div>
            <div class="field"><label for="terms">{{ __('crm.quotes.terms') }}</label><textarea id="terms" name="terms" rows="3" maxlength="5000">{{ old('terms', $model->terms) }}</textarea></div>
            <div class="field"><label for="internal_notes">{{ __('crm.quotes.internal_notes') }}</label><textarea id="internal_notes" name="internal_notes" rows="2" maxlength="5000">{{ old('internal_notes', $model->internal_notes) }}</textarea><p class="help">{{ __('crm.quotes.internal_help') }}</p></div>
        </fieldset>
        <p><button class="btn primary" type="submit">{{ __('crm.save') }}</button> <a class="btn" href="{{ $model->exists ? route('recurring.show', $model) : route('recurring.index') }}">{{ __('crm.cancel') }}</a></p>
    </form>
</x-layouts.app>
