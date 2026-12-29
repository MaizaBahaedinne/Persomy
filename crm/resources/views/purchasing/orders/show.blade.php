@php($m = fn ($v) => \App\Support\Money::format($v, $order->currency, app()->getLocale()))
@php($canApprove = auth()->user()->can('purchases.approve'))
<x-layouts.app :title="__('crm.purchases.order') . ' ' . $order->reference()">
    <div class="toolbar between">
        <p class="head-meta">
            @include('purchasing.orders.status', ['status' => $order->status])
            <a href="{{ route('suppliers.show', $order->supplier) }}">{{ $order->supplier->name }}</a>
            @if ($order->title)<span class="muted">· {{ $order->title }}</span>@endif
        </p>
        <div class="actions">
            <a class="btn" href="{{ route('purchase-orders.pdf', $order) }}" target="_blank" rel="noopener">{{ __('crm.quotes.pdf') }}</a>
            @can('suppliers.edit')
                @if ($order->isDraft())
                    <a class="btn" href="{{ route('purchase-orders.edit', $order) }}">{{ __('crm.edit') }}</a>
                    <form method="post" action="{{ route('purchase-orders.finalize', $order) }}" data-confirm="{{ $needsApproval && !$canApprove ? __('crm.purchases.confirm_submit') : __('crm.purchases.confirm_approve') }}">@csrf
                        <button class="btn primary" type="submit">{{ $needsApproval && !$canApprove ? __('crm.purchases.submit') : __('crm.purchases.validate') }}</button></form>
                    @if ($order->number === null)
                        <form method="post" action="{{ route('purchase-orders.destroy', $order) }}" data-confirm="{{ __('crm.confirm') }}">@csrf @method('delete')<button class="btn danger" type="submit">{{ __('crm.delete') }}</button></form>
                    @endif
                @endif
                @if ($order->status === 'approved')
                    <form method="post" action="{{ route('purchase-orders.transition', $order) }}">@csrf<input type="hidden" name="action" value="sent"><button class="btn primary" type="submit">{{ __('crm.purchases.mark_sent') }}</button></form>
                @endif
                @if (in_array($order->status, ['approved', 'sent'], true))
                    <form method="post" action="{{ route('purchase-orders.transition', $order) }}">@csrf<input type="hidden" name="action" value="received"><button class="btn" type="submit">{{ __('crm.purchases.mark_received') }}</button></form>
                @endif
                @if (in_array($order->status, ['pending', 'approved', 'sent'], true) && $invoices->isEmpty())
                    <form method="post" action="{{ route('purchase-orders.transition', $order) }}" data-confirm="{{ __('crm.purchases.confirm_cancel') }}">@csrf<input type="hidden" name="action" value="cancel"><button class="btn danger" type="submit">{{ __('crm.purchases.cancel') }}</button></form>
                @endif
            @endcan
        </div>
    </div>

    @if ($order->isDraft() && $needsApproval)
        <div class="alert warn" role="status">{{ __('crm.purchases.needs_approval') }}</div>
    @endif
    @if ($order->isDraft() && $order->approval_comment)
        <div class="alert err" role="status"><strong>{{ __('crm.quotes.rejected_reason') }}</strong> {{ $order->approval_comment }}</div>
    @endif
    @if ($order->status === 'pending')
        @if ($canApprove)
            <section class="panel">
                <h2>{{ __('crm.quotes.approval') }}</h2>
                <p>{{ __('crm.purchases.approval_help') }}</p>
                <div class="cols">
                    <form method="post" action="{{ route('purchase-orders.approve', $order) }}" class="stack">@csrf
                        <div class="field"><label for="approve_comment">{{ __('crm.quotes.comment_optional') }}</label><textarea id="approve_comment" name="comment" rows="2" maxlength="500"></textarea></div>
                        <p><button class="btn primary" type="submit">{{ __('crm.quotes.approve') }}</button></p>
                    </form>
                    <form method="post" action="{{ route('purchase-orders.reject', $order) }}" class="stack">@csrf
                        <div class="field"><label for="reject_comment">{{ __('crm.quotes.reject_reason') }}</label><textarea id="reject_comment" name="comment" rows="2" maxlength="500" required></textarea></div>
                        <p><button class="btn danger" type="submit">{{ __('crm.quotes.reject') }}</button></p>
                    </form>
                </div>
            </section>
        @else
            <div class="alert warn" role="status">{{ __('crm.purchases.waiting_approval') }}</div>
        @endif
    @endif

    @if (in_array($order->status, ['approved', 'sent', 'received'], true) && auth()->user()->can('supplier-invoices.edit'))
        <section class="panel">
            <h2>{{ __('crm.nav.supplier_invoices') }}</h2>
            @if ($invoices->isNotEmpty())
                @include('purchasing.invoices.table', ['invoices' => $invoices, 'showSupplier' => false])
            @else
                <p class="muted">{{ __('crm.purchases.no_invoice_yet') }}</p>
            @endif
            <p><a class="btn" href="{{ route('supplier-invoices.create', ['order' => $order->id]) }}">{{ __('crm.purchases.record_invoice') }}</a></p>
        </section>
    @endif

    <div class="cols">
        <section class="panel">
            <h2>{{ __('crm.quotes.summary') }}</h2>
            <dl class="facts">
                <dt>{{ __('crm.quotes.reference') }}</dt><dd dir="ltr">{{ $order->reference() }}</dd>
                <dt>{{ __('crm.purchases.project') }}</dt><dd>@if ($order->project)<a href="{{ route('projects.show', $order->project) }}"><span dir="ltr">{{ $order->project->code }}</span> · {{ $order->project->name }}</a>@else—@endif</dd>
                <dt>{{ __('crm.quotes.issue_date') }}</dt><dd>{{ $order->issue_date->format('d/m/Y') }}</dd>
                <dt>{{ __('crm.purchases.expected_on') }}</dt><dd>{{ $order->expected_on?->format('d/m/Y') ?? '—' }}</dd>
                <dt>{{ __('crm.quotes.locale') }}</dt><dd>{{ \App\Http\Middleware\SetLocale::LOCALES[$order->locale] ?? $order->locale }} · {{ $order->currency }}</dd>
                <dt>{{ __('crm.quotes.created_by') }}</dt><dd>{{ $order->creator?->name ?? '—' }}</dd>
                @if ($order->approved_at)<dt>{{ __('crm.quotes.approved_by') }}</dt><dd>{{ $order->approver?->name }} · {{ $order->approved_at->format('d/m/Y H:i') }}@if ($order->approval_comment)<br><span class="muted">{{ $order->approval_comment }}</span>@endif</dd>@endif
                @if ($order->sent_at)<dt>{{ __('crm.quotes.sent_at') }}</dt><dd>{{ $order->sent_at->format('d/m/Y H:i') }}</dd>@endif
                @if ($order->received_at)<dt>{{ __('crm.purchases.received_at') }}</dt><dd>{{ $order->received_at->format('d/m/Y H:i') }}</dd>@endif
            </dl>
            @if ($order->internal_notes)<p class="prewrap muted">{{ $order->internal_notes }}</p>@endif
        </section>
        <section class="panel">
            <h2>{{ __('crm.quotes.totals') }}</h2>
            <dl class="facts">
                <dt>{{ __('documents.subtotal') }}</dt><dd dir="ltr">{{ $m($order->subtotal) }}</dd>
                @if ((float) $order->discount_total > 0)<dt>{{ __('documents.global_discount') }}</dt><dd dir="ltr">− {{ $m($order->discount_total) }}</dd>@endif
                <dt>{{ __('documents.net_ht') }}</dt><dd dir="ltr">{{ $m($order->net_total) }}</dd>
                @foreach ($order->tax_breakdown ?? [] as $row)<dt>{{ __('documents.vat') }} {{ rtrim(rtrim((string) $row['rate'], '0'), '.') }} %</dt><dd dir="ltr">{{ $m($row['tax']) }}</dd>@endforeach
                <dt><strong>{{ __('documents.total_ttc') }}</strong></dt><dd dir="ltr"><strong>{{ $m($order->total) }}</strong></dd>
            </dl>
        </section>
    </div>

    <section class="panel">
        <h2>{{ __('crm.quotes.lines') }}</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th scope="col">{{ __('documents.description') }}</th><th scope="col" class="num">{{ __('documents.quantity') }}</th><th scope="col" class="num">{{ __('documents.unit_price') }}</th><th scope="col" class="num">{{ __('documents.vat') }}</th><th scope="col" class="num">{{ __('documents.total_ht') }}</th></tr></thead>
                <tbody>
                @foreach ($order->lines as $line)
                    @if ($line->isSection())
                        <tr class="section-row"><th scope="rowgroup" colspan="5">{{ $line->description }}</th></tr>
                    @else
                        <tr>
                            <td class="prewrap">{{ $line->description }}</td>
                            <td class="num" dir="ltr">{{ rtrim(rtrim((string) $line->quantity, '0'), '.') }}@if ($line->unit) {{ __('documents.units.' . $line->unit) }}@endif</td>
                            <td class="num" dir="ltr">{{ $m($line->unit_price) }}</td>
                            <td class="num" dir="ltr">{{ rtrim(rtrim((string) $line->tax_rate, '0'), '.') }} %</td>
                            <td class="num" dir="ltr">{{ $m($line->line_total) }}</td>
                        </tr>
                    @endif
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($order->notes)<p class="prewrap">{{ $order->notes }}</p>@endif
    </section>
</x-layouts.app>
