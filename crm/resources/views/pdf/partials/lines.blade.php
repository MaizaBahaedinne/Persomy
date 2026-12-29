<table class="lines" autosize="1">
    <thead><tr>
        <th style="width:40%">{{ __('documents.description') }}</th>
        <th class="num" style="width:10%">{{ __('documents.quantity') }}</th>
        <th class="num" style="width:16%">{{ __('documents.unit_price') }}</th>
        <th class="num" style="width:8%">{{ __('documents.discount') }}</th>
        <th class="num" style="width:8%">{{ __('documents.vat_short') }}</th>
        <th class="num" style="width:18%">{{ __('documents.total_ht') }}</th>
    </tr></thead>
    <tbody>
    @php($k = 0)
    @foreach ($doc->lines as $line)
        @if ($line->isSection())
            <tr class="section"><td colspan="6">{{ $line->description }}</td></tr>
            @php($k = 0)
        @else
            <tr @if ($k++ % 2 === 1) class="alt" @endif>
                <td>{!! nl2br(e($line->description)) !!}</td>
                <td class="num">{{ $n($line->quantity) }}@if ($line->unit)&nbsp;{{ __('documents.units.' . $line->unit) }}@endif</td>
                <td class="num">{{ $m($line->unit_price) }}</td>
                <td class="num">@if ((float) $line->discount_percent > 0){{ $pct($line->discount_percent) }}@endif</td>
                <td class="num">{{ $pct($line->tax_rate) }}</td>
                <td class="num"><strong>{{ $m($line->line_total) }}</strong></td>
            </tr>
        @endif
    @endforeach
    </tbody>
</table>
