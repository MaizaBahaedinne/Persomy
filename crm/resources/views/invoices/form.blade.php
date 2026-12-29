@php
    $lines = old('lines', $invoice->exists ? $invoice->lines->map(fn ($l) => [
        'kind' => $l->kind, 'product_id' => $l->product_id, 'description' => $l->description,
        'quantity' => rtrim(rtrim((string) $l->quantity, '0'), '.'), 'unit' => $l->unit, 'unit_price' => (string) $l->unit_price,
        'discount_percent' => rtrim(rtrim((string) $l->discount_percent, '0'), '.'), 'tax_rate_id' => $l->tax_rate_id,
    ])->all() : []);
    for ($k = 0; $k < 3; $k++) { $lines[] = ['tax_rate_id' => $defaultTax]; }
    $credit = $invoice->isCreditNote();
@endphp
<x-layouts.app :title="$invoice->exists ? __('crm.invoices.types.' . $invoice->type) . ' · ' . $invoice->reference() : __('crm.invoices.new')">
    @if ($credit && $invoice->original)<div class="alert warn" role="status">{{ __('crm.invoices.credit_help', ['number' => $invoice->original->reference()]) }}</div>@endif
    @if (!empty($invoice->deductions))<div class="alert warn" role="status">{{ __('crm.invoices.deductions_help') }}</div>@endif
    <form method="post" action="{{ $invoice->exists ? route('invoices.update', $invoice) : route('invoices.store') }}" class="stack" data-quote-form>
        @csrf @if ($invoice->exists) @method('put') @endif
        <fieldset class="panel">
            <legend>{{ __('crm.quotes.header') }}</legend>
            <div class="grid-2">
                @if ($credit)
                    <p class="field"><span class="label">{{ __('crm.quotes.client') }}</span> <strong>{{ $invoice->company->name }}</strong> · {{ $invoice->currency }}</p>
                @else
                    <div class="field"><label for="company_id">{{ __('crm.quotes.client') }}</label>
                        <select id="company_id" name="company_id" required><option value="">—</option>
                            @foreach ($companies as $c)<option value="{{ $c->id }}" @selected((int) old('company_id', $invoice->company_id) === $c->id)>{{ $c->name }}</option>@endforeach
                        </select></div>
                @endif
                <div class="field"><label for="contact_id">{{ __('crm.quotes.contact') }}</label>
                    <select id="contact_id" name="contact_id"><option value="">—</option>
                        @foreach ($contacts as $companyName => $group)
                            <optgroup label="{{ $companyName }}">@foreach ($group as $ct)<option value="{{ $ct->id }}" @selected((int) old('contact_id', $invoice->contact_id) === $ct->id)>{{ $ct->fullName() }}</option>@endforeach</optgroup>
                        @endforeach
                    </select></div>
                <div class="field span-2"><label for="title">{{ __('crm.quotes.subject') }}</label><input id="title" name="title" value="{{ old('title', $invoice->title) }}" maxlength="200"></div>
                <div class="field"><label for="issue_date">{{ __('crm.quotes.issue_date') }}</label><input id="issue_date" name="issue_date" type="date" value="{{ old('issue_date', $invoice->issue_date?->format('Y-m-d')) }}" max="{{ today()->format('Y-m-d') }}" required></div>
                @unless ($credit)
                    <div class="field"><label for="due_date">{{ __('crm.invoices.due_date') }}</label><input id="due_date" name="due_date" type="date" value="{{ old('due_date', $invoice->due_date?->format('Y-m-d')) }}"><p class="help">{{ __('crm.invoices.due_help') }}</p></div>
                @endunless
                <div class="field"><label for="locale">{{ __('crm.quotes.locale') }}</label>
                    <select id="locale" name="locale">@foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)<option value="{{ $code }}" @selected(old('locale', $invoice->locale) === $code)>{{ $label }}</option>@endforeach</select></div>
                @unless ($credit)
                    <div class="field"><label for="currency">{{ __('crm.companies.currency') }}</label>
                        <select id="currency" name="currency" data-field="currency">@foreach ($currencies as $code)<option value="{{ $code }}" @selected(old('currency', $invoice->currency) === $code)>{{ $code }}</option>@endforeach</select></div>
                @endunless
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
                            @include('quotes.line', ['i' => $i, 'line' => $line, 'docLocale' => $invoice->locale])
                        @endforeach
                    </tbody>
                </table>
            </div>
            <template data-line-template>@include('quotes.line', ['i' => '__i__', 'line' => ['tax_rate_id' => $defaultTax], 'docLocale' => $invoice->locale])</template>
            <script type="application/json" data-catalog>@json($catalog)</script>
            <p class="actions"><button type="button" class="btn" data-add-line hidden>{{ __('crm.quotes.add_line') }}</button>
                <span class="muted">{{ __('crm.quotes.lines_help') }}</span></p>
            <div class="grid-2">
                <div class="field"><label for="discount_percent">{{ __('crm.quotes.global_discount') }}</label><input id="discount_percent" name="discount_percent" value="{{ old('discount_percent', rtrim(rtrim((string) $invoice->discount_percent, '0'), '.') ?: '0') }}" inputmode="decimal" dir="ltr" data-field="global-discount"></div>
                <p class="estimate" aria-live="polite"><span class="muted">{{ __('crm.quotes.estimate') }}</span> <strong data-estimate dir="ltr">—</strong></p>
            </div>
        </fieldset>

        <fieldset class="panel">
            <legend>{{ __('crm.quotes.texts') }}</legend>
            <div class="field"><label for="notes">{{ __('crm.quotes.notes') }}</label><textarea id="notes" name="notes" rows="3" maxlength="5000">{{ old('notes', $invoice->notes) }}</textarea></div>
            <div class="field"><label for="terms">{{ __('crm.quotes.terms') }}</label><textarea id="terms" name="terms" rows="3" maxlength="5000">{{ old('terms', $invoice->terms) }}</textarea></div>
            <div class="field"><label for="internal_notes">{{ __('crm.quotes.internal_notes') }}</label><textarea id="internal_notes" name="internal_notes" rows="2" maxlength="5000">{{ old('internal_notes', $invoice->internal_notes) }}</textarea><p class="help">{{ __('crm.quotes.internal_help') }}</p></div>
        </fieldset>
        <p><button class="btn primary" type="submit">{{ __('crm.save') }}</button> <a class="btn" href="{{ $invoice->exists ? route('invoices.show', $invoice) : route('invoices.index') }}">{{ __('crm.cancel') }}</a></p>
    </form>
</x-layouts.app>
