<x-layouts.portal :title="__('crm.portal.invoices')">
    <h1>{{ __('crm.portal.invoices') }}</h1>
    <div class="table-wrap">
        <table>
            <thead><tr><th scope="col">{{ __('crm.quotes.reference') }}</th><th scope="col">{{ __('crm.invoices.type') }}</th><th scope="col">{{ __('crm.quotes.issue_date') }}</th><th scope="col">{{ __('crm.invoices.due_date') }}</th><th scope="col">{{ __('crm.quotes.status') }}</th><th scope="col" class="num">{{ __('crm.invoices.amount') }}</th><th scope="col" class="num">{{ __('crm.invoices.balance') }}</th><th scope="col"><span class="sr-only">PDF</span></th></tr></thead>
            <tbody>
            @forelse ($invoices as $invoice)
                <tr>
                    <td dir="ltr">{{ $invoice->number }}</td>
                    <td>{{ __('crm.invoices.types.' . $invoice->type) }}</td>
                    <td>{{ $invoice->issue_date->format('d/m/Y') }}</td>
                    <td>{{ $invoice->due_date?->format('d/m/Y') ?? '—' }}</td>
                    <td>@include('invoices.status')</td>
                    <td class="num"><span dir="ltr">{{ \App\Support\Money::format($invoice->grand_total, $invoice->currency, app()->getLocale()) }}</span></td>
                    <td class="num">@if ($invoice->balance() > 0)<span dir="ltr">{{ \App\Support\Money::format($invoice->balance(), $invoice->currency, app()->getLocale()) }}</span>@endif</td>
                    <td><a href="{{ route('portal.invoices.pdf', $invoice) }}" target="_blank" rel="noopener">PDF</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted">{{ __('crm.portal.no_invoices') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.portal>
