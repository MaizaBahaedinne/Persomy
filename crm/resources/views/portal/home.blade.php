@php($money = fn ($amount, $currency) => \App\Support\Money::format($amount, $currency, app()->getLocale()))
<x-layouts.portal>
    <section class="portal-hero">
        <div>
            <p class="portal-hero-kicker">{{ $company?->name }}</p>
            <h1>{{ __('crm.portal.hello', ['name' => $contact->first_name ?: $contact->fullName()]) }}</h1>
            <p class="muted">{{ __('crm.portal.dash.intro') }}</p>
        </div>
        <a class="btn primary" href="{{ route('portal.requests.create') }}"><x-icon name="mail" :size="18" /> {{ __('crm.portal.new_request') }}</a>
    </section>

    @unless ($empty)
        <div class="kpis portal-kpis">
            <a class="panel kpi kpi-link" href="{{ route('portal.projects') }}">
                <span class="kpi-icon"><x-icon name="projects" /></span>
                <h2>{{ __('crm.portal.dash.projects') }}</h2>
                <p class="kpi-value">{{ $projects->count() }}</p>
                <p class="muted small">{{ __('crm.portal.dash.projects_help') }}</p>
            </a>
            <a class="panel kpi kpi-link" href="{{ route('portal.quotes') }}">
                <span @class(['kpi-icon', 'warn' => $quotes->isNotEmpty()])><x-icon name="quotes" /></span>
                <h2>{{ __('crm.portal.dash.quotes') }}</h2>
                <p class="kpi-value">{{ $quotes->count() }}</p>
                <p class="muted small">{{ __('crm.portal.dash.quotes_help') }}</p>
            </a>
            <a class="panel kpi kpi-link" href="{{ route('portal.invoices') }}">
                <span @class(['kpi-icon', 'err' => $overdue > 0, 'warn' => $overdue === 0 && $unpaid->isNotEmpty()])><x-icon name="invoices" /></span>
                <h2>{{ __('crm.portal.dash.to_pay') }}</h2>
                <p class="kpi-value kpi-money">
                    @forelse ($dueByCurrency as $cur => $sum)<span dir="ltr">{{ $money($sum, $cur) }}</span>@empty 0 @endforelse
                </p>
                <p class="muted small">@if ($overdue){{ trans_choice('crm.portal.notif.overdue', $overdue, ['n' => $overdue]) }}@else{{ trans_choice('crm.portal.dash.unpaid', $unpaid->count(), ['n' => $unpaid->count()]) }}@endif</p>
            </a>
            <a class="panel kpi kpi-link" href="{{ route('portal.requests') }}">
                <span class="kpi-icon"><x-icon name="inbox" /></span>
                <h2>{{ __('crm.portal.dash.requests') }}</h2>
                <p class="kpi-value">{{ $openRequests }}</p>
                <p class="muted small">{{ __('crm.portal.dash.requests_help') }}</p>
            </a>
        </div>

        @foreach ($toReview as $p)
            <section class="panel review-invite">
                <span class="kpi-icon ok"><x-icon name="heart" /></span>
                <div>
                    <h2>{{ __('crm.portal.review.invite_title', ['name' => \App\Services\PortalNotifications::isolate($p->name)]) }}</h2>
                    <p class="muted">{{ __('crm.portal.review.invite_text') }}</p>
                </div>
                <a class="btn primary" href="{{ route('portal.projects.show', $p) }}#review">{{ __('crm.portal.review.give') }}</a>
            </section>
        @endforeach

        <div class="portal-grid">
            <section class="panel">
                <div class="panel-head"><h2>{{ __('crm.portal.dash.projects_title') }}</h2><a href="{{ route('portal.projects') }}">{{ __('crm.portal.see_all') }}</a></div>
                @forelse ($projects as $project)
                    @php($next = $project->milestones->first(fn ($m) => $m->completed_at === null))
                    <article class="dash-project">
                        <div class="dash-project-head">
                            <a href="{{ route('portal.projects.show', $project) }}"><strong>{{ $project->name }}</strong></a>
                            <span @class(['badge', 'warn' => $project->status === 'on_hold'])>{{ __('crm.projects.statuses.' . $project->status) }}</span>
                        </div>
                        @include('projects.progress')
                        <p class="muted small">
                            @if ($next){{ __('crm.portal.dash.next_step', ['name' => $next->title]) }}@if ($next->due_date) · {{ $next->due_date->format('d/m/Y') }}@endif
                            @elseif ($project->due_date){{ __('crm.projects.due_on', ['date' => $project->due_date->format('d/m/Y')]) }}@endif
                        </p>
                    </article>
                @empty
                    <p class="muted">{{ __('crm.portal.no_open_projects') }}</p>
                @endforelse
            </section>

            <section class="panel">
                <div class="panel-head"><h2>{{ __('crm.portal.dash.requests_title') }}</h2><a href="{{ route('portal.requests') }}">{{ __('crm.portal.see_all') }}</a></div>
                @forelse ($requests as $r)
                    <p class="line"><a href="{{ route('portal.requests.show', $r) }}">{{ $r->subject }}</a>
                        <span @class(['badge', $r->tone() => $r->tone() !== ''])>{{ __('crm.portal.request_statuses.' . $r->status) }}</span></p>
                @empty
                    <p class="muted">{{ __('crm.portal.requests_empty') }}</p>
                @endforelse
                <p><a class="btn" href="{{ route('portal.requests.create') }}">{{ __('crm.portal.new_request') }}</a></p>
            </section>

            @if ($quotes->isNotEmpty())
                <section class="panel">
                    <div class="panel-head"><h2>{{ __('crm.portal.dash.quotes_title') }}</h2><a href="{{ route('portal.quotes') }}">{{ __('crm.portal.see_all') }}</a></div>
                    @foreach ($quotes as $q)
                        <p class="line"><a href="{{ route('portal.quotes.show', $q) }}">{{ $q->title ?: $q->reference() }}</a>
                            <span class="muted small" dir="ltr">{{ $money($q->total, $q->currency) }}</span>
                            @if ($q->valid_until)<span class="muted small">· {{ __('crm.portal.dash.valid_until', ['date' => $q->valid_until->format('d/m/Y')]) }}</span>@endif</p>
                    @endforeach
                </section>
            @endif

            <section class="panel">
                <div class="panel-head"><h2>{{ __('crm.portal.dash.invoices_title') }}</h2><a href="{{ route('portal.invoices') }}">{{ __('crm.portal.see_all') }}</a></div>
                @forelse ($invoices as $invoice)
                    <p class="line"><a href="{{ route('portal.invoices.pdf', $invoice) }}" target="_blank" rel="noopener" dir="ltr">{{ $invoice->number }}</a>
                        <span class="muted small">{{ $invoice->issue_date->format('d/m/Y') }}</span>
                        <span class="muted small" dir="ltr">{{ $money($invoice->grand_total, $invoice->currency) }}</span>
                        @include('invoices.status')</p>
                @empty
                    <p class="muted">{{ __('crm.portal.no_invoices') }}</p>
                @endforelse
            </section>
        </div>
    @endunless
</x-layouts.portal>
