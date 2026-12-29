@php
    $m = fn ($v) => new \Illuminate\Support\HtmlString('<span dir="ltr">' . e(\App\Support\Money::format($v, $order->currency, $locale)) . '</span>');
    $n = fn ($v, $d = 3) => rtrim(rtrim(number_format((float) $v, $d, ',', ''), '0'), ',');
    $pct = fn ($v) => new \Illuminate\Support\HtmlString('<span dir="ltr">' . e($n($v, 3)) . "\u{00A0}%</span>");
    $minus = '<span dir="ltr">−&nbsp;</span>';

    $meta = [__('documents.date') => e($order->issue_date->format('d/m/Y'))];
    if ($order->expected_on) {
        $meta[__('documents.expected_on')] = e($order->expected_on->format('d/m/Y'));
    }
    if ($order->project) {
        $meta[__('documents.project_ref')] = '<span dir="ltr">' . e($order->project->code) . '</span>';
    }
    $meta[__('documents.currency')] = e($order->currency);
    $rows = [[e(__('documents.subtotal')), $m($order->subtotal), false]];
    if ((float) $order->discount_total > 0) {
        $rows[] = [e(__('documents.global_discount')) . ' (' . $pct($order->discount_percent) . ')', $minus . $m($order->discount_total), false];
        $rows[] = [e(__('documents.net_total')), $m($order->net_total), true];
    }
    foreach ($order->tax_breakdown ?? [] as $row) {
        $rows[] = [e(__('documents.vat')) . ' ' . $pct($row['rate']) . '<br><span class="small muted">' . e(__('documents.base')) . ' : ' . $m($row['base']) . '</span>', $m($row['tax']), false];
    }
@endphp
@include('pdf.document', [
    'doc' => $order,
    'docTitle' => __('documents.purchase_order'),
    'meta' => $meta,
    'totalRows' => $rows,
    'grandLabel' => __('documents.total_ttc'),
    'grandValue' => $m($order->total),
    'showBank' => false,
    'partyView' => 'pdf.partials.supplier',
    'after' => 'pdf.partials.po-signature',
])
