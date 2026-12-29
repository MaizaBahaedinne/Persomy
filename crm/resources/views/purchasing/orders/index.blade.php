<x-layouts.app :title="__('crm.nav.purchase_orders')">
    @if ($pendingCount > 0)
        <p class="alert warn" role="status"><a href="{{ route('purchase-orders.index', ['status' => 'pending']) }}">{{ trans_choice('crm.notifications.purchases_pending', $pendingCount, ['n' => $pendingCount]) }}</a></p>
    @endif
    <div class="toolbar between">
        <form method="get" class="filters" role="search">
            <label for="q" class="sr-only">{{ __('crm.search') }}</label>
            <input id="q" name="q" value="{{ $q }}" placeholder="{{ __('crm.purchases.search_placeholder') }}" maxlength="100">
            <label for="status" class="sr-only">{{ __('crm.quotes.status') }}</label>
            <select id="status" name="status"><option value="">{{ __('crm.all') }}</option>
                @foreach (\App\Models\PurchaseOrder::STATUSES as $s)<option value="{{ $s }}" @selected($status === $s)>{{ __('crm.purchases.statuses.' . $s) }}</option>@endforeach</select>
            <button class="btn" type="submit">{{ __('crm.filter') }}</button>
        </form>
        @can('suppliers.edit')<a class="btn primary" href="{{ route('purchase-orders.create') }}">{{ __('crm.purchases.new') }}</a>@endcan
    </div>
    @include('purchasing.orders.table', ['orders' => $orders])
    {{ $orders->links('pagination') }}
</x-layouts.app>
