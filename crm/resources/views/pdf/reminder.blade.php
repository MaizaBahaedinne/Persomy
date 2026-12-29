@php
    $m = fn ($v) => new \Illuminate\Support\HtmlString('<span dir="ltr">' . e(\App\Support\Money::format($v, $invoice->currency, $locale)) . '</span>');
    $level = min($reminder->level, 3);
    $late = (int) $invoice->due_date->diffInDays(today());
    $doc = $invoice;
    $iso = fn ($v) => "\u{2066}" . $v . "\u{2069}";
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
@include('pdf.partials.style')
</head>
<body>
@include('pdf.partials.footer')

<div class="band">
    <table>
        <tr>
            <td style="width:50%">
                @if ($company['logo_light'])
                    <img src="{{ $company['logo_light'] }}" style="height:40pt;">
                @elseif ($company['logo'])
                    <span class="logo-pill"><img src="{{ $company['logo'] }}" style="height:34pt;"></span>
                @else
                    <span style="font-size:16pt; font-weight:bold;">{{ $company['name'] ?? '' }}</span>
                @endif
            </td>
            <td style="width:50%">
                <div class="doc-title" style="font-size:17pt;">{{ __('documents.reminder.titles.' . $level) }}</div>
                <div class="doc-ref"><span dir="ltr">{{ $invoice->number }}</span></div>
            </td>
        </tr>
    </table>
</div>
<div class="gradient"></div>

<table class="meta">
    <tr>
        <td><span class="label">{{ __('documents.date') }}</span><br><b style="font-size:9.6pt; color:#0d0a18;">{{ today()->format('d/m/Y') }}</b></td>
        <td><span class="label">{{ __('documents.types.invoice') }}</span><br><b style="font-size:9.6pt; color:#0d0a18;" dir="ltr">{{ $invoice->number }}</b></td>
        <td><span class="label">{{ __('documents.due_date') }}</span><br><b style="font-size:9.6pt; color:#0d0a18;">{{ $invoice->due_date->format('d/m/Y') }}</b></td>
        <td><span class="label">{{ __('documents.reminder.days_late') }}</span><br><b style="font-size:9.6pt; color:#b3261e;">{{ $late }}</b></td>
    </tr>
</table>

<table class="parties">
    <tr>
        <td style="width:49%" class="party">@include('pdf.partials.company')</td>
        <td style="width:2%"></td>
        <td style="width:49%" class="party party-client">@include('pdf.partials.client')</td>
    </tr>
</table>

<div style="margin-top:16pt; font-size:10pt; line-height:1.6;">
    <p>{{ __('documents.reminder.greeting') }}</p>
    <p>{{ __('documents.reminder.bodies.' . $level, ['number' => $iso($invoice->number), 'date' => $invoice->issue_date->format('d/m/Y'), 'due' => $invoice->due_date->format('d/m/Y'), 'amount' => $iso(\App\Support\Money::format($invoice->balance(), $invoice->currency, $locale))]) }}</p>
</div>

<table style="margin-top:8pt;">
    <tr>
        <td style="width:52%">@include('pdf.partials.bank')</td>
        <td style="width:4%"></td>
        <td style="width:44%">
            <table class="totals">
                <tr><td style="width:60%">{{ __('documents.reminder.invoice_total') }}</td><td class="num" style="width:40%">{{ $m($invoice->grand_total) }}</td></tr>
                @if ((float) $invoice->paid_total + (float) $invoice->withholding_total + (float) $invoice->credited_total > 0)
                    <tr><td>{{ __('documents.reminder.already_settled') }}</td><td class="num"><span dir="ltr">−&nbsp;</span>{{ $m((float) $invoice->paid_total + (float) $invoice->withholding_total + (float) $invoice->credited_total) }}</td></tr>
                @endif
            </table>
            <table class="grand">
                <tr><td style="width:42%; font-size:10pt;">{{ __('documents.reminder.balance') }}</td><td class="num" style="width:58%; white-space:nowrap;">{{ $m($invoice->balance()) }}</td></tr>
            </table>
        </td>
    </tr>
</table>

<div class="notes">{{ __('documents.reminder.already_paid') }}</div>
<p style="margin-top:14pt; font-size:10pt; line-height:1.6;">{{ __('documents.reminder.closing') }}<br><br><b style="color:#402371;">{{ $company['name'] ?? '' }}</b></p>
</body>
</html>
