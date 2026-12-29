@php($m = fn ($v) => \App\Support\Money::format($v, $base, app()->getLocale()))
<x-layouts.app :title="__('crm.nav.supplier_invoices')">
    <div class="stats">
        <p class="stat"><span class="muted">{{ __('crm.supplier_invoices.to_pay_total') }}</span> <strong dir="ltr">{{ $m($dueTotal) }}</strong></p>
        @if ($overdueTotal > 0)<p class="stat"><a href="{{ route('supplier-invoices.index', ['status' => 'overdue']) }}">{{ __('crm.supplier_invoices.overdue_total') }}</a> <strong dir="ltr" class="neg">{{ $m($overdueTotal) }}</strong></p>@endif
        @if ($draftCount > 0)<p class="stat"><a href="{{ route('supplier-invoices.index', ['status' => 'draft']) }}">{{ trans_choice('crm.notifications.supplier_invoices_draft', $draftCount, ['n' => $draftCount]) }}</a></p>@endif
    </div>
    <div class="toolbar between">
        <form method="get" class="filters" role="search">
            <label for="q" class="sr-only">{{ __('crm.search') }}</label>
            <input id="q" name="q" value="{{ $q }}" placeholder="{{ __('crm.supplier_invoices.search_placeholder') }}" maxlength="100">
            <label for="status" class="sr-only">{{ __('crm.quotes.status') }}</label>
            <select id="status" name="status">
                <option value="open" @selected($status === 'open')>{{ __('crm.supplier_invoices.statuses.open') }}</option>
                <option value="overdue" @selected($status === 'overdue')>{{ __('crm.supplier_invoices.statuses.overdue') }}</option>
                @foreach (\App\Models\SupplierInvoice::STATUSES as $s)<option value="{{ $s }}" @selected($status === $s)>{{ __('crm.supplier_invoices.statuses.' . $s) }}</option>@endforeach
                <option value="all" @selected($status === 'all')>{{ __('crm.all') }}</option>
            </select>
            <button class="btn" type="submit">{{ __('crm.filter') }}</button>
        </form>
        <a class="btn primary" href="{{ route('supplier-invoices.create') }}">{{ __('crm.supplier_invoices.new') }}</a>
    </div>
    @include('purchasing.invoices.table', ['invoices' => $invoices])
    {{ $invoices->links('pagination') }}
</x-layouts.app>
