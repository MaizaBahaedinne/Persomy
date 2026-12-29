<x-layouts.app :title="__('crm.nav.companies')">
    <div class="toolbar between">
        <form method="get" class="filters" role="search">
            <label for="q" class="sr-only">{{ __('crm.search') }}</label>
            <input id="q" name="q" value="{{ $q }}" placeholder="{{ __('crm.companies.search_placeholder') }}" maxlength="100">
            <label for="status" class="sr-only">{{ __('crm.companies.status') }}</label>
            <select id="status" name="status">
                <option value="">{{ __('crm.all') }}</option>
                @foreach (\App\Models\Company::STATUSES as $s)<option value="{{ $s }}" @selected($status === $s)>{{ __('crm.companies.statuses.' . $s) }}</option>@endforeach
            </select>
            <button class="btn" type="submit">{{ __('crm.filter') }}</button>
        </form>
        @can('companies.edit')
            <div class="actions">
                <form method="post" action="{{ route('companies.import-site') }}">@csrf<button class="btn" type="submit">{{ __('crm.companies.import_site') }}</button></form>
                <a class="btn primary" href="{{ route('companies.create') }}">{{ __('crm.companies.new') }}</a>
            </div>
        @endcan
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th scope="col">{{ __('crm.fields.name') }}</th><th scope="col">{{ __('crm.companies.status') }}</th><th scope="col">{{ __('crm.companies.tax_id') }}</th><th scope="col">{{ __('crm.companies.city') }}</th><th scope="col">{{ __('crm.contacts.title') }}</th></tr></thead>
            <tbody>
            @forelse ($companies as $c)
                <tr>
                    <td class="with-logo">
                        @if ($c->logoUrl())<img src="{{ $c->logoUrl() }}" alt="" width="28" height="28" loading="lazy">@endif
                        <a href="{{ route('companies.show', $c) }}">{{ $c->name }}</a>
                    </td>
                    <td><span @class(['badge', 'ok' => $c->status === 'client'])>{{ __('crm.companies.statuses.' . $c->status) }}</span></td>
                    <td dir="ltr">{{ $c->tax_id ?? '—' }}</td>
                    <td>{{ $c->city ?? '—' }}</td>
                    <td>{{ $c->contacts_count }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">{{ __('crm.companies.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $companies->links('pagination') }}
</x-layouts.app>
