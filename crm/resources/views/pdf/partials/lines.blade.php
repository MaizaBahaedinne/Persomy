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
    @foreach ($doc->lines as $line)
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
