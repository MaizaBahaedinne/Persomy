@php
    $lines = old('lines', $order->exists ? $order->lines->map(fn ($l) => [
        'kind' => $l->kind, 'product_id' => $l->product_id, 'description' => $l->description,
        'quantity' => rtrim(rtrim((string) $l->quantity, '0'), '.'), 'unit' => $l->unit, 'unit_price' => (string) $l->unit_price,
        'discount_percent' => rtrim(rtrim((string) $l->discount_percent, '0'), '.'), 'tax_rate_id' => $l->tax_rate_id,
    ])->all() : []);
    for ($k = 0; $k < 3; $k++) { $lines[] = ['tax_rate_id' => $defaultTax]; }
@endphp
<x-layouts.app :title="$order->exists ? $order->reference() : __('crm.purchases.new')">
    <form method="post" action="{{ $order->exists ? route('purchase-orders.update', $order) : route('purchase-orders.store') }}" class="stack" data-quote-form>
        @csrf @if ($order->exists) @method('put') @endif
        <fieldset class="panel">
            <legend>{{ __('crm.quotes.header') }}</legend>
            <div class="grid-2">
                <div class="field"><label for="supplier_id">{{ __('crm.purchases.supplier') }}</label>
                    <select id="supplier_id" name="supplier_id" required><option value="">—</option>
                        @foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected((int) old('supplier_id', $order->supplier_id) === $s->id)>{{ $s->name }}</option>@endforeach
                    </select>
                    @if ($suppliers->isEmpty())<p class="help">@can('suppliers.edit')<a href="{{ route('suppliers.create') }}">{{ __('crm.suppliers.new') }}</a>@endcan</p>@endif</div>
                <div class="field"><label for="project_id">{{ __('crm.purchases.project') }}</label>
                    <select id="project_id" name="project_id"><option value="">{{ __('crm.purchases.no_project') }}</option>
                        @foreach ($projects as $p)<option value="{{ $p->id }}" @selected((int) old('project_id', $order->project_id) === $p->id)>{{ $p->code }} · {{ $p->name }}</option>@endforeach
                    </select></div>
                <div class="field span-2"><label for="title">{{ __('crm.purchases.subject') }}</label><input id="title" name="title" value="{{ old('title', $order->title) }}" maxlength="200"></div>
                <div class="field"><label for="issue_date">{{ __('crm.quotes.issue_date') }}</label><input id="issue_date" name="issue_date" type="date" value="{{ old('issue_date', $order->issue_date?->format('Y-m-d')) }}" required></div>
                <div class="field"><label for="expected_on">{{ __('crm.purchases.expected_on') }}</label><input id="expected_on" name="expected_on" type="date" value="{{ old('expected_on', $order->expected_on?->format('Y-m-d')) }}"></div>
                <div class="field"><label for="locale">{{ __('crm.quotes.locale') }}</label>
                    <select id="locale" name="locale">@foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)<option value="{{ $code }}" @selected(old('locale', $order->locale) === $code)>{{ $label }}</option>@endforeach</select></div>
                <div class="field"><label for="currency">{{ __('crm.companies.currency') }}</label>
                    <select id="currency" name="currency" data-field="currency">@foreach ($currencies as $code)<option value="{{ $code }}" @selected(old('currency', $order->currency) === $code)>{{ $code }}</option>@endforeach</select></div>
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
                            @include('quotes.line', ['i' => $i, 'line' => $line, 'docLocale' => $order->locale])
                        @endforeach
                    </tbody>
                </table>
            </div>
            <template data-line-template>@include('quotes.line', ['i' => '__i__', 'line' => ['tax_rate_id' => $defaultTax], 'docLocale' => $order->locale])</template>
            <script type="application/json" data-catalog>@json($catalog)</script>
            <p class="actions"><button type="button" class="btn" data-add-line hidden>{{ __('crm.quotes.add_line') }}</button>
                <span class="muted">{{ __('crm.purchases.lines_help') }}</span></p>
            <div class="grid-2">
                <div class="field"><label for="discount_percent">{{ __('crm.quotes.global_discount') }}</label><input id="discount_percent" name="discount_percent" value="{{ old('discount_percent', rtrim(rtrim((string) $order->discount_percent, '0'), '.') ?: '0') }}" inputmode="decimal" dir="ltr" data-field="global-discount"></div>
                <p class="estimate" aria-live="polite"><span class="muted">{{ __('crm.quotes.estimate') }}</span> <strong data-estimate dir="ltr">—</strong></p>
            </div>
        </fieldset>

        <fieldset class="panel">
            <legend>{{ __('crm.quotes.texts') }}</legend>
            <div class="field"><label for="notes">{{ __('crm.purchases.notes') }}</label><textarea id="notes" name="notes" rows="3" maxlength="5000">{{ old('notes', $order->notes) }}</textarea></div>
            <div class="field"><label for="terms">{{ __('crm.quotes.terms') }}</label><textarea id="terms" name="terms" rows="3" maxlength="5000">{{ old('terms', $order->terms) }}</textarea></div>
            <div class="field"><label for="internal_notes">{{ __('crm.quotes.internal_notes') }}</label><textarea id="internal_notes" name="internal_notes" rows="2" maxlength="5000">{{ old('internal_notes', $order->internal_notes) }}</textarea><p class="help">{{ __('crm.quotes.internal_help') }}</p></div>
        </fieldset>
        <p><button class="btn primary" type="submit">{{ __('crm.save') }}</button> <a class="btn" href="{{ $order->exists ? route('purchase-orders.show', $order) : route('purchase-orders.index') }}">{{ __('crm.cancel') }}</a></p>
    </form>
</x-layouts.app>
