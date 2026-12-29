<x-layouts.app :title="__('crm.nav.suppliers')">
    <div class="toolbar between">
        <form method="get" class="filters" role="search">
            <label for="q" class="sr-only">{{ __('crm.search') }}</label>
            <input id="q" name="q" value="{{ $q }}" placeholder="{{ __('crm.suppliers.search_placeholder') }}" maxlength="100">
            <label for="category" class="sr-only">{{ __('crm.suppliers.category') }}</label>
            <select id="category" name="category"><option value="">{{ __('crm.suppliers.all_categories') }}</option>
                @foreach (\App\Models\Supplier::CATEGORIES as $c)<option value="{{ $c }}" @selected($category === $c)>{{ __('crm.suppliers.categories.' . $c) }}</option>@endforeach</select>
            <label for="state" class="sr-only">{{ __('crm.suppliers.state') }}</label>
            <select id="state" name="state"><option value="">{{ __('crm.suppliers.active_only') }}</option><option value="all" @selected($state === 'all')>{{ __('crm.all') }}</option></select>
            <button class="btn" type="submit">{{ __('crm.filter') }}</button>
        </form>
        @can('suppliers.edit')<a class="btn primary" href="{{ route('suppliers.create') }}">{{ __('crm.suppliers.new') }}</a>@endcan
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr>
                <th scope="col">{{ __('crm.suppliers.name') }}</th><th scope="col">{{ __('crm.suppliers.category') }}</th>
                <th scope="col">{{ __('crm.suppliers.contact') }}</th><th scope="col">{{ __('crm.suppliers.terms') }}</th>
                @can('supplier-invoices.edit')<th scope="col" class="num">{{ __('crm.suppliers.due') }}</th>@endcan
            </tr></thead>
            <tbody>
            @forelse ($suppliers as $s)
                <tr>
                    <td><a href="{{ route('suppliers.show', $s) }}">{{ $s->name }}</a>@if (!$s->is_active) <span class="badge">{{ __('crm.suppliers.inactive') }}</span>@endif
                        @if ($s->withholding_tax) <span class="badge warn" title="{{ __('crm.suppliers.withholding_help') }}">{{ __('crm.suppliers.withholding_short') }}</span>@endif</td>
                    <td>{{ $s->category ? __('crm.suppliers.categories.' . $s->category) : '—' }}</td>
                    <td>{{ $s->contact_name ?? '' }}@if ($s->email)<br><span class="muted small" dir="ltr">{{ $s->email }}</span>@endif</td>
                    <td>{{ $s->payment_terms_days !== null ? trans_choice('crm.suppliers.days', $s->payment_terms_days, ['n' => $s->payment_terms_days]) : '—' }}</td>
                    @can('supplier-invoices.edit')
                        @php($due = (float) $s->due_total - (float) $s->paid_part - (float) $s->withheld_part)
                        <td class="num">@if ($due > 0)<span dir="ltr">{{ \App\Support\Money::format($due, $s->currency, app()->getLocale()) }}</span>@endif</td>
                    @endcan
                </tr>
            @empty
                <tr><td colspan="5" class="muted">{{ __('crm.suppliers.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $suppliers->links('pagination') }}
</x-layouts.app>
