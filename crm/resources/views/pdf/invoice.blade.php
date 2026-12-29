@php
    $m = fn ($v) => new \Illuminate\Support\HtmlString('<span dir="ltr">' . e(\App\Support\Money::format($v, $invoice->currency, $locale)) . '</span>');
    $n = fn ($v, $d = 3) => rtrim(rtrim(number_format((float) $v, $d, ',', ''), '0'), ',');
    $pct = fn ($v) => new \Illuminate\Support\HtmlString('<span dir="ltr">' . e($n($v, 3)) . "\u{00A0}%</span>");
    $minus = '<span dir="ltr">−&nbsp;</span>';
    $credit = $invoice->isCreditNote();

    $meta = [__('documents.date') => e($invoice->issue_date->format('d/m/Y'))];
    if (!$credit && $invoice->due_date) {
        $meta[__('documents.due_date')] = e($invoice->due_date->format('d/m/Y'));
    }
    if ($credit && $invoice->original) {
        $meta[__('documents.credit_for')] = '<span dir="ltr">' . e($invoice->original->reference()) . '</span>';
    }
    if ($invoice->quote?->number) {
        $meta[__('documents.quote_ref')] = '<span dir="ltr">' . e($invoice->quote->reference()) . '</span>';
    }
    $meta[__('documents.currency')] = e($invoice->currency);

    $rows = [[e(__('documents.subtotal')), $m($invoice->subtotal), false]];
    if ((float) $invoice->discount_total > 0) {
        $rows[] = [e(__('documents.global_discount')) . ' (' . $pct($invoice->discount_percent) . ')', $minus . $m($invoice->discount_total), false];
    }
    foreach (collect($invoice->deductions ?? [])->groupBy('number') as $number => $ded) {
        $rows[] = [e(__('documents.deposit_deducted')) . ' <span dir="ltr">' . e($number) . '</span>', $minus . $m($ded->sum(fn ($r) => (float) $r['base'])), false];
    }
    if ((float) $invoice->discount_total > 0 || !empty($invoice->deductions)) {
        $rows[] = [e(empty($invoice->deductions) ? __('documents.net_total') : __('documents.net_ht')), $m($invoice->net_total), true];
    }
    foreach ($invoice->tax_breakdown ?? [] as $row) {
        $rows[] = [e(__('documents.vat')) . ' ' . $pct($row['rate']) . '<br><span class="small muted">' . e(__('documents.base')) . ' : ' . $m($row['base']) . '</span>', $m($row['tax']), false];
    }
    $rows[] = [e(__('documents.total_ttc')), $m($invoice->total), true];
    if ((float) $invoice->stamp_amount > 0) {
        $rows[] = [e(__('documents.stamp')), $m($invoice->stamp_amount), false];
    }
@endphp
@include('pdf.document', [
    'doc' => $invoice,
    'docTitle' => __('documents.types.' . $invoice->type),
    'meta' => $meta,
    'totalRows' => $rows,
    'grandLabel' => $credit ? __('documents.credit_total') : __('documents.amount_due'),
    'grandValue' => $m($invoice->grand_total),
    'showBank' => !$credit,
    'after' => 'pdf.partials.payment-due',
])
