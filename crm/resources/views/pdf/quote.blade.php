@php
    // Montants et pourcentages : insécables et toujours de gauche à droite (y compris en arabe).
    $m = fn ($v) => new \Illuminate\Support\HtmlString('<span dir="ltr">' . e(\App\Support\Money::format($v, $quote->currency, $locale)) . '</span>');
    $n = fn ($v, $d = 3) => rtrim(rtrim(number_format((float) $v, $d, ',', ''), '0'), ',');
    $pct = fn ($v) => new \Illuminate\Support\HtmlString('<span dir="ltr">' . e($n($v, 3)) . "\u{00A0}%</span>");
    $minus = '<span dir="ltr">−&nbsp;</span>';

    $meta = [
        __('documents.date') => e($quote->issue_date->format('d/m/Y')),
        __('documents.valid_until') => e($quote->valid_until->format('d/m/Y')),
        __('documents.currency') => e($quote->currency),
    ];
    $rows = [[e(__('documents.subtotal')), $m($quote->subtotal), false]];
    if ((float) $quote->discount_total > 0) {
        $rows[] = [e(__('documents.global_discount')) . ' (' . $pct($quote->discount_percent) . ')', $minus . $m($quote->discount_total), false];
        $rows[] = [e(__('documents.net_total')), $m($quote->net_total), true];
    }
    foreach ($quote->tax_breakdown ?? [] as $row) {
        $rows[] = [e(__('documents.vat')) . ' ' . $pct($row['rate']) . '<br><span class="small muted">' . e(__('documents.base')) . ' : ' . $m($row['base']) . '</span>', $m($row['tax']), false];
    }
@endphp
@include('pdf.document', [
    'doc' => $quote,
    'docTitle' => __('documents.quote'),
    'meta' => $meta,
    'totalRows' => $rows,
    'grandLabel' => __('documents.total_ttc'),
    'grandValue' => $m($quote->total),
    'showBank' => true,
    'after' => 'pdf.partials.acceptance',
])
