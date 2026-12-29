@php
    // Montants et pourcentages : insécables et toujours de gauche à droite (y compris en arabe).
    $m = fn ($v) => new \Illuminate\Support\HtmlString('<span dir="ltr">' . e(\App\Support\Money::format($v, $quote->currency, $locale)) . '</span>');
    $n = fn ($v, $d = 3) => rtrim(rtrim(number_format((float) $v, $d, ',', ''), '0'), ',');
    $pct = fn ($v) => new \Illuminate\Support\HtmlString('<span dir="ltr">' . e($n($v, 3)) . "\u{00A0}%</span>");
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
            <h1>{{ __('documents.quote') }}</h1>
            <strong dir="ltr">{{ $quote->reference() }}</strong><br>
            <span class="muted">{{ __('documents.date') }} : {{ $quote->issue_date->format('d/m/Y') }}<br>
            {{ __('documents.valid_until') }} : {{ $quote->valid_until->format('d/m/Y') }}</span>
        </td>
    </tr>
</table>

<table style="margin-top:14pt;">
    <tr>
        <td style="width:50%"></td>
        <td style="width:50%" class="box">
            @include('pdf.partials.client', ['doc' => $quote])
        </td>
    </tr>
</table>

@if ($quote->title)<p style="margin-top:12pt;"><strong>{{ __('documents.subject') }} :</strong> {{ $quote->title }}</p>@endif

@include('pdf.partials.lines', ['doc' => $quote])

<table style="margin-top:10pt;">
    <tr>
        <td style="width:50%; vertical-align: top;">
            @foreach ($quote->tax_breakdown ?? [] as $row)
                @if (!empty($row['mention']))<p class="small muted">{{ $row['mention'] }}</p>@endif
            @endforeach
        </td>
        <td style="width:50%">
            <table class="totals">
                <tr><td>{{ __('documents.subtotal') }}</td><td class="num">{{ $m($quote->subtotal) }}</td></tr>
                @if ((float) $quote->discount_total > 0)
                    <tr><td>{{ __('documents.global_discount') }} ({{ $pct($quote->discount_percent) }})</td><td class="num"><span dir="ltr">−&nbsp;</span>{{ $m($quote->discount_total) }}</td></tr>
                    <tr><td>{{ __('documents.net_total') }}</td><td class="num">{{ $m($quote->net_total) }}</td></tr>
                @endif
                @foreach ($quote->tax_breakdown ?? [] as $row)
                    <tr><td>{{ __('documents.vat') }} {{ $pct($row['rate']) }}<br><span class="small muted">{{ __('documents.base') }} : {{ $m($row['base']) }}</span></td><td class="num">{{ $m($row['tax']) }}</td></tr>
                @endforeach
                <tr class="grand"><td>{{ __('documents.total_ttc') }}</td><td class="num">{{ $m($quote->total) }}</td></tr>
            </table>
        </td>
    </tr>
</table>

@if ($quote->notes)<p style="margin-top:12pt;">{!! nl2br(e($quote->notes)) !!}</p>@endif
@if ($quote->terms)<p class="small"><strong>{{ __('documents.terms') }}</strong><br>{!! nl2br(e($quote->terms)) !!}</p>@endif

<table style="margin-top:20pt;">
    <tr>
        <td style="width:55%" class="small muted">
            @include('pdf.partials.bank')
        </td>
        <td style="width:45%" class="box">
            <span class="small">{{ __('documents.acceptance') }}</span>
            @if ($quote->status === 'accepted')
                <br><strong>{{ __('documents.accepted_on', ['date' => $quote->decided_at->format('d/m/Y'), 'name' => $quote->decided_by]) }}</strong>
            @else
                <br><br><br>
            @endif
        </td>
    </tr>
</table>
</body>
</html>
