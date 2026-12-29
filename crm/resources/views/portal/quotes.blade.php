<x-layouts.portal :title="__('crm.portal.quotes')">
    <h1>{{ __('crm.portal.quotes') }}</h1>
    <div class="table-wrap">
        <table>
            <thead><tr><th scope="col">{{ __('crm.quotes.reference') }}</th><th scope="col">{{ __('crm.quotes.subject') }}</th><th scope="col">{{ __('crm.quotes.status') }}</th><th scope="col">{{ __('crm.quotes.valid_until') }}</th><th scope="col" class="num">{{ __('documents.total_ttc') }}</th></tr></thead>
            <tbody>
            @forelse ($quotes as $quote)
                <tr>
                    <td dir="ltr"><a href="{{ route('portal.quotes.show', $quote) }}">{{ $quote->reference() }}</a></td>
                    <td>{{ $quote->title ?? '—' }}</td>
                    <td>@include('quotes.status', ['status' => $quote->status])</td>
                    <td>{{ $quote->valid_until->format('d/m/Y') }}</td>
                    <td class="num"><span dir="ltr">{{ \App\Support\Money::format($quote->total, $quote->currency, app()->getLocale()) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">{{ __('crm.portal.no_quotes') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.portal>
