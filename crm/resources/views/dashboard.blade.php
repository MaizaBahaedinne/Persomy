<x-layouts.app :title="__('crm.nav.dashboard')">
    @if (!$fiscalValidated)
        <div class="alert warn" role="note">{{ __('crm.dashboard.fiscal_warning') }}</div>
    @endif
    @if ($companyMissing)
        <div class="alert warn" role="note">
            {{ __('crm.dashboard.company_missing') }}
            @can('settings.manage') <a href="{{ route('admin.settings.edit') }}">{{ __('crm.nav.settings') }}</a>@endcan
        </div>
    @endif
    <section class="panel">
        <h2>{{ __('crm.dashboard.welcome', ['name' => auth()->user()->name]) }}</h2>
        <p class="muted">{{ __('crm.dashboard.roles') }} : {{ auth()->user()->getRoleNames()->map(fn ($r) => __('crm.roles.' . $r))->join(', ') }}</p>
        <p class="muted">{{ __('crm.dashboard.next') }}</p>
    </section>
</x-layouts.app>
