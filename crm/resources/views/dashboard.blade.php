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
    </section>

    <div class="cols">
        @can('leads.view')
            <section class="panel">
                <h2>{{ __('crm.dashboard.new_leads') }}</h2>
                <p class="stat"><strong>{{ $openCount }}</strong> {{ __('crm.dashboard.open_leads') }}</p>
                @forelse ($newLeads as $lead)
                    <p class="line"><a href="{{ route('leads.show', $lead) }}">{{ $lead->title }}</a> <span class="muted">· {{ $lead->displayCompany() ?? $lead->displayContact() }}</span></p>
                @empty
                    <p class="muted">{{ __('crm.none') }}</p>
                @endforelse
                <p><a href="{{ route('leads.index') }}">{{ __('crm.dashboard.see_pipeline') }}</a></p>
            </section>
            <section class="panel">
                <h2>{{ __('crm.dashboard.due_leads') }}</h2>
                @forelse ($dueLeads as $lead)
                    <p class="line"><span @class(['date', 'late' => $lead->next_action_on->isPast() && !$lead->next_action_on->isToday()])>{{ $lead->next_action_on->format('d/m') }}</span> <a href="{{ route('leads.show', $lead) }}">{{ $lead->title }}</a></p>
                @empty
                    <p class="muted">{{ __('crm.none') }}</p>
                @endforelse
            </section>
        @endcan
        @can('calendar.use')
            <section class="panel">
                <h2>{{ __('crm.dashboard.next_events') }}</h2>
                @forelse ($events as $event)
                    <p class="line"><span class="date">{{ $event->starts_at->format('d/m') }}@unless ($event->all_day) {{ $event->starts_at->format('H:i') }}@endunless</span> <a href="{{ route('calendar.edit', $event) }}">{{ $event->title }}</a></p>
                @empty
                    <p class="muted">{{ __('crm.none') }}</p>
                @endforelse
                <p><a href="{{ route('calendar.index') }}">{{ __('crm.nav.calendar') }}</a></p>
            </section>
        @endcan
    </div>
</x-layouts.app>
