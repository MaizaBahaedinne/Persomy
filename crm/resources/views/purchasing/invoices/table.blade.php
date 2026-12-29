<div class="table-wrap">
    <table>
        <thead><tr>
            @if ($showSupplier ?? true)<th scope="col">{{ __('crm.purchases.supplier') }}</th>@endif
            <th scope="col">{{ __('crm.supplier_invoices.reference') }}</th><th scope="col">{{ __('crm.supplier_invoices.label') }}</th>
            <th scope="col">{{ __('crm.quotes.issue_date') }}</th><th scope="col">{{ __('crm.invoices.due_date') }}</th>
            <th scope="col">{{ __('crm.quotes.status') }}</th>
            <th scope="col" class="num">{{ __('documents.total_ttc') }}</th><th scope="col" class="num">{{ __('crm.invoices.balance') }}</th>
        </tr></thead>
        <tbody>
        @forelse ($invoices as $inv)
            <tr>
                @if ($showSupplier ?? true)<td>{{ $inv->supplier?->name }}</td>@endif
                <td><a href="{{ route('supplier-invoices.show', $inv) }}"><span dir="ltr">{{ $inv->reference ?: '#' . $inv->id }}</span></a></td>
                <td>{{ $inv->label ?? '—' }}@if ($inv->project) <span class="muted small" dir="ltr">· {{ $inv->project->code }}</span>@endif</td>
                <td>{{ $inv->issue_date->format('d/m/Y') }}</td>
                <td>{{ $inv->due_date?->format('d/m/Y') ?? '—' }}</td>
                <td>@include('purchasing.invoices.status', ['invoice' => $inv])</td>
                <td class="num"><span dir="ltr">{{ \App\Support\Money::format($inv->total, $inv->currency, app()->getLocale()) }}</span></td>
                <td class="num">@if ($inv->balance() > 0)<span dir="ltr">{{ \App\Support\Money::format($inv->balance(), $inv->currency, app()->getLocale()) }}</span>@endif</td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">{{ __('crm.supplier_invoices.empty') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
