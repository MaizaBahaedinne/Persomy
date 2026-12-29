{{--
    Gabarit commun devis / factures (charte Persomy).
    Variables : $doc, $docTitle, $meta (libellé => valeur), $totalRows [[libellé, valeur HTML, fort?]], $grandLabel, $grandValue,
    $after (vue optionnelle affichée après les totaux), $m, $n, $pct, $company, $rtl, $locale.
--}}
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
                <div class="doc-title">{{ $docTitle }}</div>
                <div class="doc-ref"><span dir="ltr">{{ $doc->reference() }}</span></div>
            </td>
        </tr>
    </table>
</div>
<div class="gradient"></div>

<table class="meta">
    <tr>
        @foreach ($meta as $label => $value)
            <td><span class="label">{{ $label }}</span><br><b style="font-size:9.6pt; color:#0d0a18;">{!! $value !!}</b></td>
        @endforeach
    </tr>
</table>

<table class="parties">
    <tr>
        <td style="width:49%" class="party">@include('pdf.partials.company')</td>
        <td style="width:2%"></td>
        <td style="width:49%" class="party party-client">@include($partyView ?? 'pdf.partials.client')</td>
    </tr>
</table>

@if ($doc->title)<p class="subject"><span class="label">{{ __('documents.subject') }}</span> <strong>{{ $doc->title }}</strong></p>@endif

@include('pdf.partials.lines')

<table style="margin-top:12pt;">
    <tr>
        <td style="width:52%">
            @foreach ($doc->tax_breakdown ?? [] as $row)
                @if (!empty($row['mention']))<p class="small muted" style="margin:0 0 4pt 0;">{{ $row['mention'] }}</p>@endif
            @endforeach
            @if ($showBank ?? true)@include('pdf.partials.bank')@endif
        </td>
        <td style="width:4%"></td>
        <td style="width:44%">
            <table class="totals">
                @foreach ($totalRows as [$label, $value, $strong])
                    <tr @if ($strong) class="strong" @endif><td style="width:60%">{!! $label !!}</td><td class="num" style="width:40%">{!! $value !!}</td></tr>
                @endforeach
            </table>
            <table class="grand">
                <tr><td style="width:42%; font-size:10pt;">{{ $grandLabel }}</td><td class="num" style="width:58%; white-space:nowrap;">{{ $grandValue }}</td></tr>
            </table>
        </td>
    </tr>
</table>

@if ($doc->notes)<div class="notes">{!! nl2br(e($doc->notes)) !!}</div>@endif
@if ($doc->terms)<div class="card"><div class="card-title">{{ __('documents.terms') }}</div>{!! nl2br(e($doc->terms)) !!}</div>@endif

@isset($after)@include($after)@endisset
</body>
</html>
