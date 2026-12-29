@php($m = fn ($v) => \App\Support\Money::format($v, $invoice->currency, app()->getLocale()))
<x-layouts.app :title="__('crm.invoices.types.' . $invoice->type) . ' ' . $invoice->reference()">
    <div class="toolbar between">
        <p class="head-meta">
            @include('invoices.status')
            <a href="{{ route('companies.show', $invoice->company) }}">{{ $invoice->company->name }}</a>
            @if ($invoice->title)<span class="muted">· {{ $invoice->title }}</span>@endif
        </p>
        <div class="actions">
            <a class="btn" href="{{ route('invoices.pdf', $invoice) }}" target="_blank" rel="noopener">{{ $invoice->isDraft() ? __('crm.invoices.preview') : __('crm.quotes.pdf') }}</a>
            @if ($invoice->isDraft())
                @can('invoices.edit')
                    <a class="btn" href="{{ route('invoices.edit', $invoice) }}">{{ __('crm.edit') }}</a>
                    <form method="post" action="{{ route('invoices.destroy', $invoice) }}" data-confirm="{{ __('crm.confirm') }}">@csrf @method('delete')<button class="btn danger" type="submit">{{ __('crm.delete') }}</button></form>
                @endcan
                @can('invoices.approve')
                    <form method="post" action="{{ route('invoices.issue', $invoice) }}" data-confirm="{{ __('crm.invoices.confirm_issue') }}">@csrf<button class="btn primary" type="submit" @disabled(!$fiscalValidated)>{{ __('crm.invoices.issue') }}</button></form>
                @endcan
            @elseif (!$invoice->isCreditNote())
                @can('invoices.edit')
                    <form method="post" action="{{ route('invoices.credit-note', $invoice) }}" data-confirm="{{ __('crm.invoices.confirm_credit') }}">@csrf<button class="btn" type="submit">{{ __('crm.invoices.make_credit') }}</button></form>
                @endcan
            @endif
        </div>
    </div>

    @if ($invoice->isDraft())
        @if (!$fiscalValidated)
            <div class="alert warn" role="status">{{ __('crm.invoices.fiscal_not_validated') }}</div>
        @else
            <div class="alert warn" role="status">{{ __('crm.invoices.draft_help') }}</div>
        @endif
    @endif

    <div class="cols">
        <section class="panel">
            <h2>{{ __('crm.quotes.summary') }}</h2>
            <dl class="facts">
                <dt>{{ __('crm.invoices.type') }}</dt><dd>{{ __('crm.invoices.types.' . $invoice->type) }}</dd>
                <dt>{{ __('crm.quotes.reference') }}</dt><dd dir="ltr">{{ $invoice->reference() }}</dd>
                <dt>{{ __('crm.quotes.contact') }}</dt><dd>{{ $invoice->contact?->fullName() ?? '—' }}</dd>
                <dt>{{ __('crm.quotes.issue_date') }}</dt><dd>{{ $invoice->issue_date->format('d/m/Y') }}</dd>
                @unless ($invoice->isCreditNote())<dt>{{ __('crm.invoices.due_date') }}</dt><dd>{{ $invoice->due_date?->format('d/m/Y') ?? __('crm.invoices.due_at_issue') }}</dd>@endunless
                @if ($invoice->quote)<dt>{{ __('crm.quotes.quote') }}</dt><dd><a href="{{ route('quotes.show', $invoice->quote) }}" dir="ltr">{{ $invoice->quote->reference() }}</a></dd>@endif
                @if ($invoice->original)<dt>{{ __('crm.invoices.credit_for') }}</dt><dd><a href="{{ route('invoices.show', $invoice->original) }}" dir="ltr">{{ $invoice->original->reference() }}</a></dd>@endif
                @if ($invoice->recurring)<dt>{{ __('crm.nav.recurring') }}</dt><dd>@can('recurring.manage')<a href="{{ route('recurring.show', $invoice->recurring) }}">{{ $invoice->recurring->frequencyLabel() }}</a>@else{{ $invoice->recurring->frequencyLabel() }}@endcan</dd>@endif
                @if ($invoice->reminders->isNotEmpty())
                    <dt>{{ __('crm.nav.reminders') }}</dt>
                    <dd>@foreach ($invoice->reminders as $r){{ __('documents.reminder.titles.' . min($r->level, 3)) }} · {{ __($r->status === 'pending' ? 'crm.reminders.to_send' : 'crm.reminders.statuses.' . ($r->status === 'sent' ? $r->channel : 'skipped')) }}@unless ($loop->last)<br>@endunless @endforeach</dd>
                @endif
                <dt>{{ __('crm.quotes.created_by') }}</dt><dd>{{ $invoice->creator?->name ?? '—' }}</dd>
                @if ($invoice->issued_at)
                    <dt>{{ __('crm.invoices.issued_by') }}</dt><dd>{{ $invoice->issuer?->name }} · {{ $invoice->issued_at->format('d/m/Y H:i') }}</dd>
                    <dt>{{ __('crm.invoices.fingerprint') }}</dt><dd><code class="small" dir="ltr">{{ substr((string) $invoice->pdf_sha256, 0, 16) }}…</code></dd>
                @endif
            </dl>
            @if ($invoice->creditNotes->isNotEmpty())
                <h3>{{ __('crm.invoices.credit_notes') }}</h3>
                <ul>@foreach ($invoice->creditNotes as $cn)<li><a href="{{ route('invoices.show', $cn) }}" dir="ltr">{{ $cn->reference() }}</a> · <span dir="ltr">{{ $m($cn->total) }}</span> @include('invoices.status', ['invoice' => $cn])</li>@endforeach</ul>
            @endif
        </section>
        <section class="panel">
            <h2>{{ __('crm.quotes.totals') }}</h2>
            <dl class="facts totals">
                <dt>{{ __('documents.subtotal') }}</dt><dd dir="ltr">{{ $m($invoice->subtotal) }}</dd>
                @if ((float) $invoice->discount_total > 0)<dt>{{ __('documents.global_discount') }}</dt><dd dir="ltr">− {{ $m($invoice->discount_total) }}</dd>@endif
                @if ((float) $invoice->deposit_total > 0)<dt>{{ __('documents.deposit_deducted') }}</dt><dd dir="ltr">− {{ $m($invoice->deposit_total) }}</dd>@endif
                <dt>{{ __('documents.net_ht') }}</dt><dd dir="ltr">{{ $m($invoice->net_total) }}</dd>
                @foreach ($invoice->tax_breakdown ?? [] as $row)
                    <dt>{{ __('documents.vat') }} <span dir="ltr">{{ rtrim(rtrim($row['rate'], '0'), '.') }}&nbsp;%</span></dt><dd dir="ltr">{{ $m($row['tax']) }}</dd>
                @endforeach
                <dt>{{ __('documents.total_ttc') }}</dt><dd dir="ltr">{{ $m($invoice->total) }}</dd>
                @if ((float) $invoice->stamp_amount > 0)<dt>{{ __('documents.stamp') }}</dt><dd dir="ltr">{{ $m($invoice->stamp_amount) }}</dd>@endif
                <dt><strong>{{ $invoice->isCreditNote() ? __('documents.credit_total') : __('documents.amount_due') }}</strong></dt><dd dir="ltr"><strong>{{ $m($invoice->grand_total) }}</strong></dd>
                @if (!$invoice->isCreditNote() && !$invoice->isDraft())
                    @if ((float) $invoice->paid_total > 0)<dt>{{ __('crm.invoices.paid') }}</dt><dd dir="ltr">− {{ $m($invoice->paid_total) }}</dd>@endif
                    @if ((float) $invoice->withholding_total > 0)<dt>{{ __('crm.invoices.withholding') }}</dt><dd dir="ltr">− {{ $m($invoice->withholding_total) }}</dd>@endif
                    @if ((float) $invoice->credited_total > 0)<dt>{{ __('crm.invoices.credited') }}</dt><dd dir="ltr">− {{ $m($invoice->credited_total) }}</dd>@endif
                    <dt><strong>{{ $invoice->balance() < 0 ? __('crm.invoices.to_refund') : __('crm.invoices.balance') }}</strong></dt><dd dir="ltr"><strong>{{ $m(abs($invoice->balance())) }}</strong></dd>
                @endif
            </dl>
        </section>
    </div>

    @if (!$invoice->isCreditNote() && !$invoice->isDraft())
        <section class="panel">
            <h2>{{ __('crm.invoices.payments') }}</h2>
            @if ($invoice->payments->isNotEmpty())
                <div class="table-wrap">
                    <table>
                        <thead><tr><th scope="col">{{ __('crm.quotes.issue_date') }}</th><th scope="col">{{ __('crm.invoices.method') }}</th><th scope="col">{{ __('crm.invoices.reference') }}</th><th scope="col" class="num">{{ __('crm.invoices.amount_received') }}</th><th scope="col" class="num">{{ __('crm.invoices.withholding') }}</th><th scope="col"><span class="sr-only">{{ __('crm.actions') }}</span></th></tr></thead>
                        <tbody>
                        @foreach ($invoice->payments as $p)
                            <tr>
                                <td>{{ $p->paid_on->format('d/m/Y') }}</td>
                                <td>{{ __('crm.invoices.methods.' . $p->method) }}</td>
                                <td>{{ $p->reference ?? '—' }}@if ($p->withholding_ref)<br><span class="muted">{{ __('crm.invoices.certificate') }} {{ $p->withholding_ref }}</span>@endif</td>
                                <td class="num"><span dir="ltr">{{ $m($p->amount) }}</span></td>
                                <td class="num">@if ((float) $p->withholding_amount > 0)<span dir="ltr">{{ $m($p->withholding_amount) }}</span>@endif</td>
                                <td>@can('invoices.edit')<form method="post" action="{{ route('payments.destroy', $p) }}" data-confirm="{{ __('crm.confirm') }}">@csrf @method('delete')<button class="link danger-link" type="submit">{{ __('crm.delete') }}</button></form>@endcan</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="muted">{{ __('crm.invoices.no_payments') }}</p>
            @endif
            @can('invoices.edit')
                @if ($invoice->balance() > 0)
                    <form method="post" action="{{ route('invoices.payments.store', $invoice) }}" class="stack">@csrf
                        <h3>{{ __('crm.invoices.add_payment') }}</h3>
                        <div class="grid-3">
                            <div class="field"><label for="paid_on">{{ __('crm.quotes.issue_date') }}</label><input id="paid_on" name="paid_on" type="date" value="{{ old('paid_on', today()->format('Y-m-d')) }}" max="{{ today()->format('Y-m-d') }}" required></div>
                            <div class="field"><label for="method">{{ __('crm.invoices.method') }}</label>
                                <select id="method" name="method">@foreach ($methods as $method)<option value="{{ $method }}" @selected(old('method', 'transfer') === $method)>{{ __('crm.invoices.methods.' . $method) }}</option>@endforeach</select></div>
                            <div class="field"><label for="reference">{{ __('crm.invoices.reference') }}</label><input id="reference" name="reference" value="{{ old('reference') }}" maxlength="120"></div>
                            <div class="field"><label for="amount">{{ __('crm.invoices.amount_received') }}</label><input id="amount" name="amount" inputmode="decimal" dir="ltr" required value="{{ old('amount', number_format($invoice->balance() - (float) ($suggestedWithholding ?? 0), 3, '.', '')) }}"></div>
                            <div class="field"><label for="withholding_amount">{{ __('crm.invoices.withholding') }}</label><input id="withholding_amount" name="withholding_amount" inputmode="decimal" dir="ltr" value="{{ old('withholding_amount', $suggestedWithholding ?? '0') }}">
                                <p class="help">{{ $suggestedWithholding !== null ? __('crm.invoices.withholding_suggested') : __('crm.invoices.withholding_help') }}</p></div>
                            <div class="field"><label for="withholding_ref">{{ __('crm.invoices.certificate') }}</label><input id="withholding_ref" name="withholding_ref" value="{{ old('withholding_ref') }}" maxlength="80"></div>
                        </div>
                        <div class="field"><label for="pnotes">{{ __('crm.invoices.payment_note') }}</label><input id="pnotes" name="notes" value="{{ old('notes') }}" maxlength="500"></div>
                        <p><button class="btn primary" type="submit">{{ __('crm.invoices.save_payment') }}</button></p>
                    </form>
                @endif
            @endcan
        </section>
    @endif

    <section class="panel">
        <h2>{{ __('crm.quotes.lines') }}</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th scope="col">{{ __('documents.description') }}</th><th scope="col" class="num">{{ __('documents.quantity') }}</th><th scope="col" class="num">{{ __('documents.unit_price') }}</th><th scope="col" class="num">{{ __('documents.vat') }}</th><th scope="col" class="num">{{ __('documents.total_ht') }}</th></tr></thead>
                <tbody>
                @foreach ($invoice->lines as $line)
                    @if ($line->isSection())
                        <tr class="section-row"><th scope="rowgroup" colspan="5">{{ $line->description }}</th></tr>
                    @else
                        <tr>
                            <td class="pre">{{ $line->description }}</td>
                            <td class="num">{{ rtrim(rtrim((string) $line->quantity, '0'), '.') }} {{ $line->unit ? __('documents.units.' . $line->unit) : '' }}</td>
                            <td class="num"><span dir="ltr">{{ $m($line->unit_price) }}</span>@if ((float) $line->discount_percent > 0)<br><span class="muted">− <span dir="ltr">{{ rtrim(rtrim((string) $line->discount_percent, '0'), '.') }}&nbsp;%</span></span>@endif</td>
                            <td class="num"><span dir="ltr">{{ rtrim(rtrim((string) $line->tax_rate, '0'), '.') }}&nbsp;%</span></td>
                            <td class="num"><span dir="ltr">{{ $m($line->line_total) }}</span></td>
                        </tr>
                    @endif
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($invoice->notes)<p class="notes">{{ $invoice->notes }}</p>@endif
        @if ($invoice->internal_notes)<p class="notes muted"><strong>{{ __('crm.quotes.internal_notes') }} :</strong> {{ $invoice->internal_notes }}</p>@endif
    </section>
</x-layouts.app>
