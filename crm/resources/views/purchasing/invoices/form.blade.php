<x-layouts.app :title="$invoice->exists ? __('crm.supplier_invoices.edit') : __('crm.supplier_invoices.new')">
    <form method="post" action="{{ $invoice->exists ? route('supplier-invoices.update', $invoice) : route('supplier-invoices.store') }}" enctype="multipart/form-data" class="stack">
        @csrf @if ($invoice->exists) @method('put') @endif
        <fieldset class="panel">
            <legend>{{ __('crm.quotes.header') }}</legend>
            <div class="grid-2">
                <div class="field"><label for="supplier_id">{{ __('crm.purchases.supplier') }}</label>
                    <select id="supplier_id" name="supplier_id" required><option value="">—</option>
                        @foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected((int) old('supplier_id', $invoice->supplier_id) === $s->id)>{{ $s->name }}</option>@endforeach
                    </select></div>
                <div class="field"><label for="reference">{{ __('crm.supplier_invoices.reference') }}</label><input id="reference" name="reference" value="{{ old('reference', $invoice->reference) }}" maxlength="80" dir="ltr"><p class="help">{{ __('crm.supplier_invoices.reference_help') }}</p></div>
                <div class="field span-2"><label for="label">{{ __('crm.supplier_invoices.label') }}</label><input id="label" name="label" value="{{ old('label', $invoice->label) }}" maxlength="200"></div>
                <div class="field"><label for="category">{{ __('crm.suppliers.category') }}</label>
                    <select id="category" name="category"><option value="">—</option>@foreach (\App\Models\Supplier::CATEGORIES as $c)<option value="{{ $c }}" @selected(old('category', $invoice->category) === $c)>{{ __('crm.suppliers.categories.' . $c) }}</option>@endforeach</select></div>
                <div class="field"><label for="purchase_order_id">{{ __('crm.supplier_invoices.order') }}</label>
                    <select id="purchase_order_id" name="purchase_order_id"><option value="">—</option>
                        @foreach ($orders as $o)<option value="{{ $o->id }}" @selected((int) old('purchase_order_id', $invoice->purchase_order_id) === $o->id)>{{ $o->reference() }} · {{ $o->supplier?->name }}</option>@endforeach
                    </select></div>
                <div class="field"><label for="project_id">{{ __('crm.purchases.project') }}</label>
                    <select id="project_id" name="project_id"><option value="">{{ __('crm.purchases.no_project') }}</option>
                        @foreach ($projects as $p)<option value="{{ $p->id }}" @selected((int) old('project_id', $invoice->project_id) === $p->id)>{{ $p->code }} · {{ $p->name }}</option>@endforeach
                    </select></div>
                <div class="field"><label for="currency">{{ __('crm.companies.currency') }}</label>
                    <select id="currency" name="currency">@foreach ($currencies as $code)<option value="{{ $code }}" @selected(old('currency', $invoice->currency) === $code)>{{ $code }}</option>@endforeach</select></div>
                <div class="field"><label for="issue_date">{{ __('crm.supplier_invoices.issue_date') }}</label><input id="issue_date" name="issue_date" type="date" value="{{ old('issue_date', $invoice->issue_date?->format('Y-m-d')) }}" max="{{ today()->format('Y-m-d') }}" required></div>
                <div class="field"><label for="due_date">{{ __('crm.invoices.due_date') }}</label><input id="due_date" name="due_date" type="date" value="{{ old('due_date', $invoice->due_date?->format('Y-m-d')) }}"><p class="help">{{ __('crm.supplier_invoices.due_help') }}</p></div>
            </div>
        </fieldset>
        <fieldset class="panel">
            <legend>{{ __('crm.supplier_invoices.amounts') }}</legend>
            <p class="help">{{ __('crm.supplier_invoices.amounts_help') }}</p>
            <div class="table-wrap">
                <table>
                    <thead><tr><th scope="col">{{ __('documents.vat') }} (%)</th><th scope="col">{{ __('crm.supplier_invoices.base') }}</th></tr></thead>
                    <tbody>
                    @foreach (array_values($rows) as $i => $r)
                        <tr>
                            <td><label for="rate_{{ $i }}" class="sr-only">{{ __('documents.vat') }}</label><input id="rate_{{ $i }}" name="rows[{{ $i }}][rate]" value="{{ is_numeric($r['rate'] ?? null) ? rtrim(rtrim((string) $r['rate'], '0'), '.') : ($r['rate'] ?? '') }}" list="vat-rates" inputmode="decimal" dir="ltr"></td>
                            <td><label for="base_{{ $i }}" class="sr-only">{{ __('crm.supplier_invoices.base') }}</label><input id="base_{{ $i }}" name="rows[{{ $i }}][base]" value="{{ $r['base'] ?? '' }}" inputmode="decimal" dir="ltr"></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <datalist id="vat-rates">@foreach ($rates as $r)<option value="{{ $r }}"></option>@endforeach</datalist>
            <div class="grid-2">
                <div class="field"><label for="stamp_amount">{{ __('crm.supplier_invoices.stamp') }}</label><input id="stamp_amount" name="stamp_amount" value="{{ old('stamp_amount', (float) $invoice->stamp_amount > 0 ? $invoice->stamp_amount : '0') }}" inputmode="decimal" dir="ltr"></div>
            </div>
        </fieldset>
        <fieldset class="panel">
            <legend>{{ __('crm.supplier_invoices.document') }}</legend>
            @if ($invoice->file_path)<p><a href="{{ route('supplier-invoices.file', $invoice) }}" target="_blank" rel="noopener">{{ $invoice->file_name ?: __('crm.supplier_invoices.view_file') }}</a></p>@endif
            <div class="field"><label for="file">{{ $invoice->file_path ? __('crm.supplier_invoices.replace_file') : __('crm.supplier_invoices.file') }}</label><input id="file" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/*"><p class="help">{{ __('crm.supplier_invoices.file_help') }}</p></div>
            <div class="field"><label for="notes">{{ __('crm.quotes.internal_notes') }}</label><textarea id="notes" name="notes" rows="2" maxlength="5000">{{ old('notes', $invoice->notes) }}</textarea></div>
        </fieldset>
        <p><button class="btn primary" type="submit">{{ __('crm.save') }}</button> <a class="btn" href="{{ $invoice->exists ? route('supplier-invoices.show', $invoice) : route('supplier-invoices.index') }}">{{ __('crm.cancel') }}</a></p>
    </form>
</x-layouts.app>
