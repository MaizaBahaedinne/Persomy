<x-layouts.app :title="__('crm.nav.recurring_costs')">
    <div class="toolbar between">
        <p class="stat"><span class="muted">{{ __('crm.recurring_costs.monthly_total') }}</span> <strong dir="ltr">{{ \App\Support\Money::format($monthly, $base, app()->getLocale()) }}</strong></p>
        <a class="btn primary" href="{{ route('recurring-costs.create') }}">{{ __('crm.recurring_costs.new') }}</a>
    </div>
    <p class="help">{{ __('crm.recurring_costs.intro') }}</p>
    <div class="table-wrap">
        <table>
            <thead><tr>
                <th scope="col">{{ __('crm.recurring_costs.label') }}</th><th scope="col">{{ __('crm.purchases.supplier') }}</th>
                <th scope="col">{{ __('crm.recurring.frequency') }}</th><th scope="col">{{ __('crm.recurring.next_date') }}</th>
                <th scope="col" class="num">{{ __('documents.total_ht') }}</th><th scope="col">{{ __('crm.quotes.status') }}</th>
                <th scope="col"><span class="sr-only">{{ __('crm.actions') }}</span></th>
            </tr></thead>
            <tbody>
            @forelse ($costs as $c)
                <tr>
                    <td><a href="{{ route('recurring-costs.edit', $c) }}">{{ $c->label }}</a>@if ($c->category)<br><span class="muted small">{{ __('crm.suppliers.categories.' . $c->category) }}</span>@endif @if ($c->project)<span class="muted small" dir="ltr">· {{ $c->project->code }}</span>@endif</td>
                    <td>{{ $c->supplier?->name }}</td>
                    <td>{{ $c->frequencyLabel() }}</td>
                    <td>{{ $c->is_active ? $c->next_date->format('d/m/Y') : '—' }}</td>
                    <td class="num"><span dir="ltr">{{ \App\Support\Money::format($c->net_amount, $c->currency, app()->getLocale()) }}</span></td>
                    <td><span @class(['badge', 'ok' => $c->is_active])>{{ $c->is_active ? __('crm.recurring.states.active') : __('crm.recurring.states.paused') }}</span></td>
                    <td><div class="actions">
                        @if ($c->is_active)<form method="post" action="{{ route('recurring-costs.generate', $c) }}" data-confirm="{{ __('crm.recurring_costs.confirm_generate') }}">@csrf<button class="btn small" type="submit">{{ __('crm.recurring_costs.generate') }}</button></form>@endif
                        <form method="post" action="{{ route('recurring-costs.toggle', $c) }}">@csrf<button class="btn small" type="submit">{{ $c->is_active ? __('crm.recurring_costs.pause') : __('crm.recurring_costs.resume') }}</button></form>
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">{{ __('crm.recurring_costs.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>
