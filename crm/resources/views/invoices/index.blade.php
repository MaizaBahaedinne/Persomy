<x-layouts.app :title="__('crm.nav.invoices')">
    <div class="stats">
        @foreach ($outstanding as $currency => $amount)
            <p class="stat"><span class="muted">{{ __('crm.invoices.outstanding') }}</span> <strong dir="ltr">{{ \App\Support\Money::format($amount, $currency, app()->getLocale()) }}</strong></p>
        @endforeach
        @if ($overdueCount > 0)<p class="stat"><a href="{{ route('invoices.index', ['status' => 'overdue']) }}">{{ trans_choice('crm.invoices.overdue_count', $overdueCount, ['n' => $overdueCount]) }}</a></p>@endif
    </div>
    <div class="toolbar between">
        <form method="get" class="filters" role="search">
            <label for="q" class="sr-only">{{ __('crm.search') }}</label>
            <input id="q" name="q" value="{{ $q }}" placeholder="{{ __('crm.quotes.search_placeholder') }}" maxlength="100">
            <label for="type" class="sr-only">{{ __('crm.invoices.type') }}</label>
            <select id="type" name="type">
                <option value="">{{ __('crm.invoices.all_types') }}</option>
                @foreach (\App\Models\Invoice::TYPES as $t)<option value="{{ $t }}" @selected($type === $t)>{{ __('crm.invoices.types.' . $t) }}</option>@endforeach
            </select>
            <label for="status" class="sr-only">{{ __('crm.quotes.status') }}</label>
            <select id="status" name="status">
                <option value="">{{ __('crm.all') }}</option>
                <option value="unpaid" @selected($status === 'unpaid')>{{ __('crm.invoices.statuses.unpaid') }}</option>
                <option value="overdue" @selected($status === 'overdue')>{{ __('crm.invoices.statuses.overdue') }}</option>
                @foreach (\App\Models\Invoice::STATUSES as $s)<option value="{{ $s }}" @selected($status === $s)>{{ __('crm.invoices.statuses.' . $s) }}</option>@endforeach
            </select>
            <button class="btn" type="submit">{{ __('crm.filter') }}</button>
        </form>
        @can('invoices.edit')<a class="btn primary" href="{{ route('invoices.create') }}">{{ __('crm.invoices.new') }}</a>@endcan
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr>
                <th scope="col">{{ __('crm.quotes.reference') }}</th><th scope="col">{{ __('crm.invoices.type') }}</th><th scope="col">{{ __('crm.quotes.client') }}</th>
                <th scope="col">{{ __('crm.quotes.issue_date') }}</th><th scope="col">{{ __('crm.invoices.due_date') }}</th><th scope="col">{{ __('crm.quotes.status') }}</th>
                <th scope="col" class="num">{{ __('crm.invoices.amount') }}</th><th scope="col" class="num">{{ __('crm.invoices.balance') }}</th>
            </tr></thead>
            <tbody>
            @forelse ($invoices as $invoice)
                <tr>
                    <td><a href="{{ route('invoices.show', $invoice) }}"><span dir="ltr">{{ $invoice->reference() }}</span></a></td>
                    <td>{{ __('crm.invoices.types.' . $invoice->type) }}</td>
                    <td>{{ $invoice->company?->name }}</td>
                    <td>{{ $invoice->issue_date->format('d/m/Y') }}</td>
                    <td>{{ $invoice->due_date?->format('d/m/Y') ?? '—' }}</td>
                    <td>@include('invoices.status')</td>
                    <td class="num"><span dir="ltr">{{ \App\Support\Money::format($invoice->grand_total, $invoice->currency, app()->getLocale()) }}</span></td>
                    <td class="num">@if ($invoice->balance() != 0)<span dir="ltr">{{ \App\Support\Money::format($invoice->balance(), $invoice->currency, app()->getLocale()) }}</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted">{{ __('crm.invoices.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $invoices->links('pagination') }}
</x-layouts.app>
