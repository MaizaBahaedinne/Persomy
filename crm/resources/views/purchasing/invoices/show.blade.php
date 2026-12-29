@php($m = fn ($v) => \App\Support\Money::format($v, $invoice->currency, app()->getLocale()))
<x-layouts.app :title="__('crm.supplier_invoices.title', ['ref' => $invoice->reference ?: '#' . $invoice->id])">
    <div class="toolbar between">
        <p class="head-meta">
            @include('purchasing.invoices.status', ['invoice' => $invoice])
            <a href="{{ route('suppliers.show', $invoice->supplier) }}">{{ $invoice->supplier->name }}</a>
            @if ($invoice->label)<span class="muted">· {{ $invoice->label }}</span>@endif
        </p>
        <div class="actions">
            @if ($invoice->file_path)<a class="btn" href="{{ route('supplier-invoices.file', $invoice) }}" target="_blank" rel="noopener">{{ __('crm.supplier_invoices.view_file') }}</a>@endif
            @if ($invoice->status === 'draft')
                <form method="post" action="{{ route('supplier-invoices.confirm', $invoice) }}">@csrf<button class="btn primary" type="submit">{{ __('crm.supplier_invoices.confirm') }}</button></form>
            @endif
            @if ($invoice->payments->isEmpty())
                <a class="btn" href="{{ route('supplier-invoices.edit', $invoice) }}">{{ __('crm.edit') }}</a>
                <form method="post" action="{{ route('supplier-invoices.destroy', $invoice) }}" data-confirm="{{ __('crm.confirm') }}">@csrf @method('delete')<button class="btn danger" type="submit">{{ __('crm.delete') }}</button></form>
            @endif
        </div>
    </div>
    @if ($invoice->status === 'draft')
        <div class="alert warn" role="status">{{ __('crm.supplier_invoices.draft_help') }}</div>
    @endif

    <div class="cols">
        <section class="panel">
            <h2>{{ __('crm.quotes.summary') }}</h2>
            <dl class="facts">
                <dt>{{ __('crm.supplier_invoices.reference') }}</dt><dd dir="ltr">{{ $invoice->reference ?? '—' }}</dd>
                <dt>{{ __('crm.suppliers.category') }}</dt><dd>{{ $invoice->category ? __('crm.suppliers.categories.' . $invoice->category) : '—' }}</dd>
                <dt>{{ __('crm.supplier_invoices.issue_date') }}</dt><dd>{{ $invoice->issue_date->format('d/m/Y') }}</dd>
                <dt>{{ __('crm.invoices.due_date') }}</dt><dd>{{ $invoice->due_date?->format('d/m/Y') ?? '—' }}</dd>
                <dt>{{ __('crm.supplier_invoices.order') }}</dt><dd>@if ($invoice->order)<a href="{{ route('purchase-orders.show', $invoice->order) }}" dir="ltr">{{ $invoice->order->reference() }}</a>@else—@endif</dd>
                <dt>{{ __('crm.purchases.project') }}</dt><dd>@if ($invoice->project)<a href="{{ route('projects.show', $invoice->project) }}"><span dir="ltr">{{ $invoice->project->code }}</span> · {{ $invoice->project->name }}</a>@else—@endif</dd>
                @if ($invoice->recurringCost)<dt>{{ __('crm.nav.recurring_costs') }}</dt><dd><a href="{{ route('recurring-costs.edit', $invoice->recurringCost) }}">{{ $invoice->recurringCost->label }}</a></dd>@endif
            </dl>
            @if ($invoice->notes)<p class="prewrap muted">{{ $invoice->notes }}</p>@endif
        </section>
        <section class="panel">
            <h2>{{ __('crm.quotes.totals') }}</h2>
            <dl class="facts">
                @foreach ($invoice->tax_breakdown ?? [] as $row)
                    <dt>{{ __('crm.supplier_invoices.base') }} · {{ __('documents.vat') }} {{ rtrim(rtrim((string) $row['rate'], '0'), '.') }} %</dt><dd dir="ltr">{{ $m($row['base']) }} + {{ $m($row['tax']) }}</dd>
                @endforeach
                <dt>{{ __('documents.net_ht') }}</dt><dd dir="ltr">{{ $m($invoice->net_total) }}</dd>
                <dt>{{ __('documents.vat') }}</dt><dd dir="ltr">{{ $m($invoice->tax_total) }}</dd>
                @if ((float) $invoice->stamp_amount > 0)<dt>{{ __('crm.supplier_invoices.stamp') }}</dt><dd dir="ltr">{{ $m($invoice->stamp_amount) }}</dd>@endif
                <dt><strong>{{ __('documents.total_ttc') }}</strong></dt><dd dir="ltr"><strong>{{ $m($invoice->total) }}</strong></dd>
                @if ($invoice->status !== 'draft')
                    <dt>{{ __('crm.supplier_invoices.paid') }}</dt><dd dir="ltr">{{ $m($invoice->paid_total) }}</dd>
                    @if ((float) $invoice->withholding_total > 0)<dt>{{ __('crm.invoices.withholding') }}</dt><dd dir="ltr">{{ $m($invoice->withholding_total) }}</dd>@endif
                    <dt><strong>{{ __('crm.invoices.balance') }}</strong></dt><dd dir="ltr"><strong>{{ $m($invoice->balance()) }}</strong></dd>
                @endif
            </dl>
        </section>
    </div>

    @if ($invoice->status !== 'draft')
        <section class="panel">
            <h2>{{ __('crm.supplier_invoices.payments') }}</h2>
            @if ($invoice->payments->isNotEmpty())
                <div class="table-wrap">
                    <table>
                        <thead><tr><th scope="col">{{ __('crm.quotes.issue_date') }}</th><th scope="col">{{ __('crm.invoices.method') }}</th><th scope="col">{{ __('crm.invoices.reference') }}</th><th scope="col" class="num">{{ __('crm.supplier_invoices.amount_paid') }}</th><th scope="col" class="num">{{ __('crm.invoices.withholding') }}</th><th scope="col"><span class="sr-only">{{ __('crm.actions') }}</span></th></tr></thead>
                        <tbody>
                        @foreach ($invoice->payments as $p)
                            <tr>
                                <td>{{ $p->paid_on->format('d/m/Y') }}</td>
                                <td>{{ __('crm.invoices.methods.' . $p->method) }}</td>
                                <td>{{ $p->reference ?? '' }}@if ($p->withholding_ref)<br><span class="muted small">{{ __('crm.invoices.certificate') }} {{ $p->withholding_ref }}</span>@endif</td>
                                <td class="num" dir="ltr">{{ $m($p->amount) }}</td>
                                <td class="num" dir="ltr">@if ((float) $p->withholding_amount > 0){{ $m($p->withholding_amount) }}@endif</td>
                                <td><form method="post" action="{{ route('supplier-payments.destroy', $p) }}" data-confirm="{{ __('crm.confirm') }}">@csrf @method('delete')<button class="btn small" type="submit">{{ __('crm.delete') }}</button></form></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            @if ($invoice->balance() > 0)
                @php($suggested = $invoice->supplier->withholding_tax ? null : '0')
                <form method="post" action="{{ route('supplier-invoices.payments.store', $invoice) }}" class="stack">@csrf
                    <h3>{{ __('crm.supplier_invoices.add_payment') }}</h3>
                    <div class="grid-3">
                        <div class="field"><label for="paid_on">{{ __('crm.supplier_invoices.paid_on') }}</label><input id="paid_on" name="paid_on" type="date" value="{{ old('paid_on', today()->format('Y-m-d')) }}" max="{{ today()->format('Y-m-d') }}" required></div>
                        <div class="field"><label for="method">{{ __('crm.invoices.method') }}</label>
                            <select id="method" name="method">@foreach ($methods as $method)<option value="{{ $method }}" @selected(old('method', 'transfer') === $method)>{{ __('crm.invoices.methods.' . $method) }}</option>@endforeach</select></div>
                        <div class="field"><label for="reference">{{ __('crm.invoices.reference') }}</label><input id="reference" name="reference" value="{{ old('reference') }}" maxlength="120"></div>
                        <div class="field"><label for="amount">{{ __('crm.supplier_invoices.amount_paid') }}</label><input id="amount" name="amount" inputmode="decimal" dir="ltr" required value="{{ old('amount', number_format($invoice->balance(), 3, '.', '')) }}"></div>
                        <div class="field"><label for="withholding_amount">{{ __('crm.invoices.withholding') }}</label><input id="withholding_amount" name="withholding_amount" inputmode="decimal" dir="ltr" value="{{ old('withholding_amount', '0') }}">
                            <p class="help">{{ $invoice->supplier->withholding_tax ? __('crm.supplier_invoices.withholding_due') : __('crm.supplier_invoices.withholding_help') }}</p></div>
                        <div class="field"><label for="withholding_ref">{{ __('crm.invoices.certificate') }}</label><input id="withholding_ref" name="withholding_ref" value="{{ old('withholding_ref') }}" maxlength="80"></div>
                    </div>
                    <div class="field"><label for="pnotes">{{ __('crm.invoices.payment_note') }}</label><input id="pnotes" name="notes" value="{{ old('notes') }}" maxlength="500"></div>
                    <p><button class="btn primary" type="submit">{{ __('crm.invoices.save_payment') }}</button></p>
                </form>
            @endif
        </section>
    @endif
</x-layouts.app>
