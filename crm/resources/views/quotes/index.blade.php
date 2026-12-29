<x-layouts.app :title="__('crm.nav.quotes')">
    @if ($pendingCount > 0)
        @can('quotes.approve')<div class="alert warn" role="status"><a href="{{ route('quotes.index', ['status' => 'pending']) }}">{{ trans_choice('crm.quotes.pending_count', $pendingCount, ['n' => $pendingCount]) }}</a></div>@endcan
    @endif
    <div class="toolbar between">
        <form method="get" class="filters" role="search">
            <label for="q" class="sr-only">{{ __('crm.search') }}</label>
            <input id="q" name="q" value="{{ $q }}" placeholder="{{ __('crm.quotes.search_placeholder') }}" maxlength="100">
            <label for="status" class="sr-only">{{ __('crm.quotes.status') }}</label>
            <select id="status" name="status">
                <option value="">{{ __('crm.quotes.all_current') }}</option>
                @foreach (\App\Models\Quote::STATUSES as $s)<option value="{{ $s }}" @selected($status === $s)>{{ __('crm.quotes.statuses.' . $s) }}</option>@endforeach
            </select>
            <button class="btn" type="submit">{{ __('crm.filter') }}</button>
        </form>
        @can('quotes.edit')<a class="btn primary" href="{{ route('quotes.create') }}">{{ __('crm.quotes.new') }}</a>@endcan
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr>
                <th scope="col">{{ __('crm.quotes.reference') }}</th><th scope="col">{{ __('crm.quotes.client') }}</th>
                <th scope="col">{{ __('crm.quotes.subject') }}</th><th scope="col">{{ __('crm.quotes.status') }}</th>
                <th scope="col">{{ __('crm.quotes.valid_until') }}</th><th scope="col" class="num">{{ __('crm.quotes.total_ht') }}</th>
            </tr></thead>
            <tbody>
            @forelse ($quotes as $quote)
                <tr>
                    <td dir="ltr"><a href="{{ route('quotes.show', $quote) }}">{{ $quote->reference() }}</a></td>
                    <td>{{ $quote->company?->name }}</td>
                    <td>{{ $quote->title ?? '—' }}</td>
                    <td>@include('quotes.status', ['status' => $quote->status])</td>
                    <td>{{ $quote->valid_until?->format('d/m/Y') }}</td>
                    <td class="num"><span dir="ltr">{{ \App\Support\Money::format($quote->net_total, $quote->currency, app()->getLocale()) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">{{ __('crm.quotes.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $quotes->links('pagination') }}
</x-layouts.app>
