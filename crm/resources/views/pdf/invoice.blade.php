@php
    $m = fn ($v) => new \Illuminate\Support\HtmlString('<span dir="ltr">' . e(\App\Support\Money::format($v, $invoice->currency, $locale)) . '</span>');
    $n = fn ($v, $d = 3) => rtrim(rtrim(number_format((float) $v, $d, ',', ''), '0'), ',');
    $pct = fn ($v) => new \Illuminate\Support\HtmlString('<span dir="ltr">' . e($n($v, 3)) . "\u{00A0}%</span>");
    $credit = $invoice->isCreditNote();
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
@include('pdf.partials.style')
</head>
<body>
@include('pdf.partials.footer')

<table class="head">
    <tr>
        <td style="width:55%">
            @include('pdf.partials.company')
        </td>
        <td style="width:45%; text-align: {{ $rtl ? 'left' : 'right' }};">
            <h1>{{ __('documents.types.' . $invoice->type) }}</h1>
            <strong dir="ltr">{{ $invoice->reference() }}</strong><br>
            <span class="muted">{{ __('documents.date') }} : {{ $invoice->issue_date->format('d/m/Y') }}
            @if (!$credit && $invoice->due_date)<br>{{ __('documents.due_date') }} : {{ $invoice->due_date->format('d/m/Y') }}@endif
            @if ($credit && $invoice->original)<br>{{ __('documents.credit_for') }} <span dir="ltr">{{ $invoice->original->reference() }}</span> ({{ $invoice->original->issue_date->format('d/m/Y') }})@endif
            @if ($invoice->quote?->number)<br>{{ __('documents.quote_ref') }} : <span dir="ltr">{{ $invoice->quote->reference() }}</span>@endif
            </span>
        </td>
    </tr>
</table>

<table style="margin-top:14pt;">
    <tr>
        <td style="width:50%"></td>
        <td style="width:50%" class="box">
            @include('pdf.partials.client', ['doc' => $invoice])
        </td>
    </tr>
</table>

@if ($invoice->title)<p style="margin-top:12pt;"><strong>{{ __('documents.subject') }} :</strong> {{ $invoice->title }}</p>@endif

@include('pdf.partials.lines', ['doc' => $invoice])

<table style="margin-top:10pt;">
    <tr>
        <td style="width:50%; vertical-align: top;">
            @foreach ($invoice->tax_breakdown ?? [] as $row)
                @if (!empty($row['mention']))<p class="small muted">{{ $row['mention'] }}</p>@endif
            @endforeach
        </td>
        <td style="width:50%">
            <table class="totals">
                <tr><td>{{ __('documents.subtotal') }}</td><td class="num">{{ $m($invoice->subtotal) }}</td></tr>
                @if ((float) $invoice->discount_total > 0)
                    <tr><td>{{ __('documents.global_discount') }} ({{ $pct($invoice->discount_percent) }})</td><td class="num"><span dir="ltr">−&nbsp;</span>{{ $m($invoice->discount_total) }}</td></tr>
                @endif
                @foreach (collect($invoice->deductions ?? [])->groupBy('number') as $number => $rows)
                    <tr><td>{{ __('documents.deposit_deducted') }} <span dir="ltr">{{ $number }}</span></td><td class="num"><span dir="ltr">−&nbsp;</span>{{ $m($rows->sum(fn ($r) => (float) $r['base'])) }}</td></tr>
                @endforeach
                @if ((float) $invoice->discount_total > 0 || !empty($invoice->deductions))
                    <tr><td>{{ empty($invoice->deductions) ? __('documents.net_total') : __('documents.net_ht') }}</td><td class="num">{{ $m($invoice->net_total) }}</td></tr>
                @endif
                @foreach ($invoice->tax_breakdown ?? [] as $row)
                    <tr><td>{{ __('documents.vat') }} {{ $pct($row['rate']) }}<br><span class="small muted">{{ __('documents.base') }} : {{ $m($row['base']) }}</span></td><td class="num">{{ $m($row['tax']) }}</td></tr>
                @endforeach
                <tr><td>{{ __('documents.total_ttc') }}</td><td class="num">{{ $m($invoice->total) }}</td></tr>
                @if ((float) $invoice->stamp_amount > 0)
                    <tr><td>{{ __('documents.stamp') }}</td><td class="num">{{ $m($invoice->stamp_amount) }}</td></tr>
                @endif
                <tr class="grand"><td>{{ $credit ? __('documents.credit_total') : __('documents.amount_due') }}</td><td class="num">{{ $m($invoice->grand_total) }}</td></tr>
            </table>
        </td>
    </tr>
</table>

@if ($invoice->notes)<p style="margin-top:12pt;">{!! nl2br(e($invoice->notes)) !!}</p>@endif
@if ($invoice->terms)<p class="small"><strong>{{ __('documents.terms') }}</strong><br>{!! nl2br(e($invoice->terms)) !!}</p>@endif

@if (!$credit)
    <table style="margin-top:16pt;">
        <tr>
            <td style="width:60%" class="small muted">
                @include('pdf.partials.bank')
            </td>
            <td style="width:40%" class="small muted">
                @if ($invoice->due_date){{ __('documents.payment_by', ['date' => $invoice->due_date->format('d/m/Y')]) }}@endif
            </td>
        </tr>
    </table>
@endif
</body>
</html>
