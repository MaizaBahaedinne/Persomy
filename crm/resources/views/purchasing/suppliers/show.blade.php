@php($m = fn ($v, $c = null) => \App\Support\Money::format($v, $c ?? $supplier->currency, app()->getLocale()))
<x-layouts.app :title="$supplier->name">
    <div class="toolbar between">
        <p class="head-meta">
            @if ($supplier->category)<span class="badge">{{ __('crm.suppliers.categories.' . $supplier->category) }}</span>@endif
            @if (!$supplier->is_active)<span class="badge">{{ __('crm.suppliers.inactive') }}</span>@endif
            @if ($supplier->withholding_tax)<span class="badge warn">{{ __('crm.suppliers.withholding_short') }}</span>@endif
        </p>
        <div class="actions">
            @can('suppliers.edit')
                <a class="btn" href="{{ route('purchase-orders.create', ['supplier' => $supplier->id]) }}">{{ __('crm.purchases.new') }}</a>
            @endcan
            @can('supplier-invoices.edit')
                <a class="btn" href="{{ route('supplier-invoices.create', ['supplier' => $supplier->id]) }}">{{ __('crm.supplier_invoices.new') }}</a>
                <a class="btn" href="{{ route('recurring-costs.create', ['supplier' => $supplier->id]) }}">{{ __('crm.recurring_costs.new') }}</a>
            @endcan
            @can('suppliers.edit')<a class="btn" href="{{ route('suppliers.edit', $supplier) }}">{{ __('crm.edit') }}</a>@endcan
        </div>
    </div>
    <div class="cols">
        <section class="panel">
            <h2>{{ __('crm.suppliers.identity') }}</h2>
            <dl class="facts">
                <dt>{{ __('crm.suppliers.tax_id') }}</dt><dd dir="ltr">{{ $supplier->tax_id ?? '—' }}</dd>
                <dt>{{ __('crm.suppliers.contact') }}</dt><dd>{{ $supplier->contact_name ?? '—' }}</dd>
                <dt>{{ __('crm.suppliers.email') }}</dt><dd dir="ltr">@if ($supplier->email)<a href="mailto:{{ $supplier->email }}">{{ $supplier->email }}</a>@else—@endif</dd>
                <dt>{{ __('crm.suppliers.phone') }}</dt><dd dir="ltr">{{ $supplier->phone ?? '—' }}</dd>
                <dt>{{ __('crm.suppliers.address') }}</dt><dd>@if ($supplier->address)<span class="prewrap">{{ $supplier->address }}</span><br>@endif{{ $supplier->city }} {{ $supplier->country }}</dd>
                @if ($supplier->website)<dt>{{ __('crm.suppliers.website') }}</dt><dd dir="ltr"><a href="{{ $supplier->website }}" target="_blank" rel="noopener noreferrer">{{ $supplier->website }}</a></dd>@endif
            </dl>
        </section>
        <section class="panel">
            <h2>{{ __('crm.suppliers.payment') }}</h2>
            <dl class="facts">
                <dt>{{ __('crm.companies.currency') }}</dt><dd>{{ $supplier->currency }}</dd>
                <dt>{{ __('crm.suppliers.terms') }}</dt><dd>{{ $supplier->payment_terms_days !== null ? trans_choice('crm.suppliers.days', $supplier->payment_terms_days, ['n' => $supplier->payment_terms_days]) : '—' }}</dd>
                <dt>{{ __('crm.suppliers.bank') }}</dt><dd>{{ $supplier->bank_name ?? '—' }}</dd>
                <dt>{{ __('crm.suppliers.rib') }}</dt><dd dir="ltr">{{ $supplier->rib ?? '—' }}</dd>
                <dt>{{ __('crm.suppliers.iban') }}</dt><dd dir="ltr">{{ $supplier->iban ?? '—' }}</dd>
                @can('supplier-invoices.edit')<dt><strong>{{ __('crm.suppliers.due') }}</strong></dt><dd dir="ltr"><strong>{{ $m($due) }}</strong></dd>@endcan
            </dl>
            @if ($supplier->notes)<p class="prewrap muted">{{ $supplier->notes }}</p>@endif
        </section>
    </div>

    <section class="panel">
        <h2>{{ __('crm.nav.purchase_orders') }}</h2>
        @include('purchasing.orders.table', ['orders' => $orders, 'showSupplier' => false])
    </section>
    @can('supplier-invoices.edit')
        <section class="panel">
            <h2>{{ __('crm.nav.supplier_invoices') }}</h2>
            @include('purchasing.invoices.table', ['invoices' => $invoices, 'showSupplier' => false])
        </section>
        @if ($costs->isNotEmpty())
            <section class="panel">
                <h2>{{ __('crm.nav.recurring_costs') }}</h2>
                <ul>@foreach ($costs as $c)<li><a href="{{ route('recurring-costs.edit', $c) }}">{{ $c->label }}</a> · {{ $c->frequencyLabel() }} · <span dir="ltr">{{ $m($c->net_amount, $c->currency) }}</span> @if (!$c->is_active)<span class="badge">{{ __('crm.recurring.states.paused') }}</span>@endif</li>@endforeach</ul>
            </section>
        @endif
    @endcan
</x-layouts.app>
