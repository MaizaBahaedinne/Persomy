<x-layouts.app :title="__('crm.nav.recurring')">
    <p class="lead">{{ __('crm.recurring.intro') }}</p>
    <div class="toolbar between">
        <form method="get" class="filters">
            <label for="state" class="sr-only">{{ __('crm.quotes.status') }}</label>
            <select id="state" name="state">
                <option value="">{{ __('crm.all') }}</option>
                <option value="active" @selected($state === 'active')>{{ __('crm.recurring.states.active') }}</option>
                <option value="stopped" @selected($state === 'stopped')>{{ __('crm.recurring.states.stopped') }}</option>
            </select>
            <button class="btn" type="submit">{{ __('crm.filter') }}</button>
        </form>
        <a class="btn primary" href="{{ route('recurring.create') }}">{{ __('crm.recurring.new') }}</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr>
                <th scope="col">{{ __('crm.quotes.client') }}</th><th scope="col">{{ __('crm.quotes.subject') }}</th>
                <th scope="col">{{ __('crm.recurring.frequency') }}</th><th scope="col">{{ __('crm.recurring.next_date') }}</th>
                <th scope="col">{{ __('crm.recurring.occurrences') }}</th><th scope="col">{{ __('crm.quotes.status') }}</th>
                <th scope="col" class="num">{{ __('crm.recurring.amount') }}</th>
            </tr></thead>
            <tbody>
            @forelse ($models as $model)
                <tr>
                    <td><a href="{{ route('recurring.show', $model) }}">{{ $model->company?->name }}</a></td>
                    <td>{{ $model->title ?? '—' }}</td>
                    <td>{{ $model->frequencyLabel() }}</td>
                    <td>{{ $model->is_active ? $model->next_date->format('d/m/Y') : '—' }}</td>
                    <td>{{ $model->occurrences }}@if ($model->max_occurrences) / {{ $model->max_occurrences }}@endif</td>
                    <td>@include('recurring.status')</td>
                    <td class="num">@if ($estimates[$model->id])<span dir="ltr">{{ \App\Support\Money::format($estimates[$model->id], $model->currency, app()->getLocale()) }}</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">{{ __('crm.recurring.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $models->links('pagination') }}
</x-layouts.app>
