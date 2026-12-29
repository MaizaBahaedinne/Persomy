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
<style>
    body { font-family: dejavusans; font-size: 9.5pt; color: #0f172a; }
    .muted { color: #5b6477; }
    h1 { font-size: 20pt; margin: 0; color: #1d4ed8; }
    table { width: 100%; border-collapse: collapse; }
    .head td { vertical-align: top; }
    .box { border: 0.6pt solid #cfd6e4; padding: 8pt; }
    .lines th { background: #eef2f8; font-size: 8.5pt; padding: 5pt; text-align: {{ $rtl ? 'right' : 'left' }}; border-bottom: 0.6pt solid #cfd6e4; }
    .lines td { padding: 5pt; border-bottom: 0.4pt solid #e3e8f0; vertical-align: top; }
    .lines .num { text-align: {{ $rtl ? 'left' : 'right' }}; white-space: nowrap; }
    .lines .section td { background: #f6f8fc; font-weight: bold; }
    .totals td { padding: 3pt 5pt; }
    .totals .num { text-align: {{ $rtl ? 'left' : 'right' }}; }
    .grand td { font-weight: bold; font-size: 11pt; border-top: 0.8pt solid #0f172a; }
    .small { font-size: 8pt; }
</style>
</head>
<body>
<htmlpagefooter name="footer">
    <div class="small muted" style="text-align:center; border-top: 0.4pt solid #cfd6e4; padding-top: 4pt;">
        {{ collect([$company['name'], $company['legal_form'], $company['tax_id'] ? __('documents.tax_id') . ' ' . $company['tax_id'] : null, $company['trade_register'] ? __('documents.trade_register') . ' ' . $company['trade_register'] : null])->filter()->join(' · ') }}
        @if ($company['footer'])<br>{{ $company['footer'] }}@endif
        <br>{PAGENO} / {nbpg}
    </div>
</htmlpagefooter>
<sethtmlpagefooter name="footer" value="on" />

<table class="head">
    <tr>
        <td style="width:55%">
            @if ($company['logo'])<img src="{{ $company['logo'] }}" style="max-height:48pt; max-width:160pt;"><br>@endif
            <strong>{{ $company['name'] ?? '' }}</strong><br>
            <span class="muted">
                @if ($company['address']){!! nl2br(e($company['address'])) !!}<br>@endif
                @if ($company['city']){{ $company['city'] }}<br>@endif
                @if ($company['phone'])<span dir="ltr">{{ $company['phone'] }}</span><br>@endif
                @if ($company['email']){{ $company['email'] }}@endif
            </span>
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
            <span class="muted small">{{ __('documents.client') }}</span><br>
            <strong>{{ $quote->company->name }}</strong><br>
            @if ($quote->contact){{ $quote->contact->fullName() }}<br>@endif
            @if ($quote->company->address){!! nl2br(e($quote->company->address)) !!}<br>@endif
            {{ trim($quote->company->postal_code . ' ' . $quote->company->city) }} {{ $quote->company->country }}<br>
            @if ($quote->company->tax_id)<span class="small">{{ __('documents.tax_id') }} : <span dir="ltr">{{ $quote->company->tax_id }}</span></span>@endif
        </td>
    </tr>
</table>

@if ($quote->title)<p style="margin-top:12pt;"><strong>{{ __('documents.subject') }} :</strong> {{ $quote->title }}</p>@endif

<table class="lines" style="margin-top:10pt; table-layout: fixed;" autosize="1">
    <thead><tr>
        <th style="width:38%">{{ __('documents.description') }}</th>
        <th class="num" style="width:10%">{{ __('documents.quantity') }}</th>
        <th class="num" style="width:16%">{{ __('documents.unit_price') }}</th>
        <th class="num" style="width:9%">{{ __('documents.discount') }}</th>
        <th class="num" style="width:9%">{{ __('documents.vat_short') }}</th>
        <th class="num" style="width:18%">{{ __('documents.total_ht') }}</th>
    </tr></thead>
    <tbody>
    @foreach ($quote->lines as $line)
        @if ($line->isSection())
            <tr class="section"><td colspan="6">{{ $line->description }}</td></tr>
        @else
            <tr>
                <td>{!! nl2br(e($line->description)) !!}</td>
                <td class="num">{{ $n($line->quantity) }}@if ($line->unit)&nbsp;{{ __('documents.units.' . $line->unit) }}@endif</td>
                <td class="num">{{ $m($line->unit_price) }}</td>
                <td class="num">@if ((float) $line->discount_percent > 0){{ $pct($line->discount_percent) }}@endif</td>
                <td class="num">{{ $pct($line->tax_rate) }}</td>
                <td class="num">{{ $m($line->line_total) }}</td>
            </tr>
        @endif
    @endforeach
    </tbody>
</table>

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
            @if ($company['iban'] || $company['rib'])
                <strong>{{ __('documents.bank_details') }}</strong><br>
                @if ($company['bank']){{ $company['bank'] }}<br>@endif
                @if ($company['rib'])RIB : <span dir="ltr">{{ $company['rib'] }}</span><br>@endif
                @if ($company['iban'])IBAN : <span dir="ltr">{{ $company['iban'] }}</span><br>@endif
                @if ($company['bic'])BIC : <span dir="ltr">{{ $company['bic'] }}</span>@endif
            @endif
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
