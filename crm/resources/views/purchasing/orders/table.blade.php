<div class="table-wrap">
    <table>
        <thead><tr>
            <th scope="col">{{ __('crm.quotes.reference') }}</th>
            @if ($showSupplier ?? true)<th scope="col">{{ __('crm.purchases.supplier') }}</th>@endif
            <th scope="col">{{ __('crm.purchases.subject') }}</th><th scope="col">{{ __('crm.purchases.project') }}</th>
            <th scope="col">{{ __('crm.quotes.issue_date') }}</th><th scope="col">{{ __('crm.quotes.status') }}</th>
            <th scope="col" class="num">{{ __('documents.total_ht') }}</th>
        </tr></thead>
        <tbody>
        @forelse ($orders as $o)
            <tr>
                <td><a href="{{ route('purchase-orders.show', $o) }}"><span dir="ltr">{{ $o->reference() }}</span></a></td>
                @if ($showSupplier ?? true)<td>{{ $o->supplier?->name }}</td>@endif
                <td>{{ $o->title ?? '—' }}</td>
                <td>@if ($o->project)<span dir="ltr">{{ $o->project->code }}</span>@else—@endif</td>
                <td>{{ $o->issue_date->format('d/m/Y') }}</td>
                <td>@include('purchasing.orders.status', ['status' => $o->status])</td>
                <td class="num"><span dir="ltr">{{ \App\Support\Money::format($o->net_total, $o->currency, app()->getLocale()) }}</span></td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">{{ __('crm.purchases.empty') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
