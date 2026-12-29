<x-layouts.app :title="__('crm.nav.tax_rates')">
    <p class="alert warn">{{ __('settings.fiscal_help') }}</p>
    <p class="toolbar"><a class="btn primary" href="{{ route('admin.tax-rates.create') }}">{{ __('crm.tax.new') }}</a></p>
    <div class="table-wrap">
        <table>
            <thead><tr><th scope="col">{{ __('crm.fields.name') }}</th><th scope="col">{{ __('crm.tax.rate') }}</th><th scope="col">{{ __('crm.tax.default') }}</th><th scope="col">{{ __('crm.fields.active') }}</th></tr></thead>
            <tbody>
            @foreach ($rates as $r)
                <tr>
                    <td><a href="{{ route('admin.tax-rates.edit', $r) }}">{{ $r->name }}</a></td>
                    <td dir="ltr">{{ rtrim(rtrim($r->rate, '0'), '.') }} %</td>
                    <td>@if ($r->is_default)<span class="badge ok">{{ __('crm.yes') }}</span>@endif</td>
                    <td>@if ($r->is_active)<span class="badge ok">{{ __('crm.yes') }}</span>@else<span class="badge">{{ __('crm.no') }}</span>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.app>
