<x-layouts.app :title="$company->name">
    @if (session('invite_link'))
        <div class="alert ok" role="status">
            <p>{{ __('crm.portal.link_once') }}</p>
            <p><input class="copy" readonly value="{{ session('invite_link') }}" dir="ltr" aria-label="{{ __('crm.portal.link') }}" data-select></p>
        </div>
    @endif
    <div class="toolbar between">
        <p class="head-meta">
            @if ($company->logoUrl())<img src="{{ $company->logoUrl() }}" alt="" width="40" height="40">@endif
            <span @class(['badge', 'ok' => $company->status === 'client'])>{{ __('crm.companies.statuses.' . $company->status) }}</span>
            <span class="muted">{{ __('crm.companies.types.' . $company->type) }}@if ($company->source !== 'manual') · {{ __('crm.companies.sources.' . $company->source) }}@endif</span>
        </p>
        <div class="actions">
            @can('leads.edit')<a class="btn" href="{{ route('leads.create', ['company' => $company->id]) }}">{{ __('crm.leads.new') }}</a>@endcan
            @can('calendar.use')<a class="btn" href="{{ route('calendar.create', ['related_type' => 'company', 'related_id' => $company->id]) }}">{{ __('crm.calendar.new') }}</a>@endcan
            @can('companies.edit')<a class="btn primary" href="{{ route('companies.edit', $company) }}">{{ __('crm.edit') }}</a>@endcan
        </div>
    </div>

    <div class="cols">
        <section class="panel">
            <h2>{{ __('crm.companies.identity') }}</h2>
            <dl class="facts">
                <dt>{{ __('crm.companies.tax_id') }}</dt><dd dir="ltr">{{ $company->tax_id ?? '—' }}</dd>
                <dt>{{ __('crm.fields.email') }}</dt><dd dir="ltr">@if ($company->email)<a href="mailto:{{ $company->email }}">{{ $company->email }}</a>@else—@endif</dd>
                <dt>{{ __('crm.companies.phone') }}</dt><dd dir="ltr">{{ $company->phone ?? '—' }}</dd>
                <dt>{{ __('crm.companies.website') }}</dt><dd dir="ltr">@if ($company->website)<a href="{{ $company->website }}" rel="noopener noreferrer" target="_blank">{{ $company->website }}</a>@else—@endif</dd>
                <dt>{{ __('crm.companies.address') }}</dt><dd>{{ collect([$company->address, trim($company->postal_code . ' ' . $company->city), $company->country])->filter()->join(', ') ?: '—' }}</dd>
                <dt>{{ __('crm.companies.doc_locale') }}</dt><dd>{{ \App\Http\Middleware\SetLocale::LOCALES[$company->locale] ?? $company->locale }} · {{ $company->currency }}</dd>
                <dt>{{ __('crm.companies.payment_terms') }}</dt><dd>{{ $company->payment_terms_days !== null ? trans_choice('crm.days', $company->payment_terms_days, ['n' => $company->payment_terms_days]) : __('crm.companies.default_terms') }}</dd>
                <dt>{{ __('crm.companies.withholding') }}</dt><dd>{{ $company->withholding_tax ? __('crm.yes') : __('crm.no') }}</dd>
                <dt>{{ __('crm.companies.owner') }}</dt><dd>{{ $company->owner?->name ?? '—' }}</dd>
            </dl>
            @if ($company->notes)<p class="notes">{{ $company->notes }}</p>@endif
        </section>

        <section class="panel">
            <div class="panel-head"><h2>{{ __('crm.contacts.title') }}</h2>@can('companies.edit')<a class="btn" href="{{ route('contacts.create', $company) }}">{{ __('crm.contacts.new') }}</a>@endcan</div>
            @forelse ($company->contacts as $contact)
                <article class="contact">
                    <p><strong>{{ $contact->fullName() }}</strong> @if ($contact->is_primary)<span class="badge ok">{{ __('crm.contacts.primary') }}</span>@endif
                        @if ($contact->job_title)<br><span class="muted">{{ $contact->job_title }}</span>@endif</p>
                    <p dir="ltr" class="muted">@if ($contact->email)<a href="mailto:{{ $contact->email }}">{{ $contact->email }}</a>@endif @if ($contact->phone) · {{ $contact->phone }}@endif</p>
                    <div class="actions">
                        @can('companies.edit')<a href="{{ route('contacts.edit', $contact) }}">{{ __('crm.edit') }}</a>@endcan
                        @can('portal.manage')
                            @if ($contact->clientAccount)
                                <span class="muted">{{ __('crm.portal.access') }} : {{ $contact->clientAccount->is_active ? __('crm.portal.active') : __('crm.portal.inactive') }}@if ($contact->clientAccount->password === null) ({{ __('crm.portal.pending') }})@endif</span>
                                <form method="post" action="{{ route('contacts.portal.toggle', $contact) }}">@csrf<button class="link" type="submit">{{ $contact->clientAccount->is_active ? __('crm.portal.disable') : __('crm.portal.enable') }}</button></form>
                                <form method="post" action="{{ route('contacts.portal.invite', $contact) }}">@csrf<button class="link" type="submit">{{ __('crm.portal.new_link') }}</button></form>
                            @elseif ($contact->email)
                                <form method="post" action="{{ route('contacts.portal.invite', $contact) }}">@csrf<button class="link" type="submit">{{ __('crm.portal.invite') }}</button></form>
                            @endif
                        @endcan
                    </div>
                </article>
            @empty
                <p class="muted">{{ __('crm.contacts.empty') }}</p>
            @endforelse
        </section>
    </div>

    <div class="cols">
        @can('leads.view')
            <section class="panel">
                <h2>{{ __('crm.nav.leads') }}</h2>
                @forelse ($company->leads as $lead)
                    <p class="line"><a href="{{ route('leads.show', $lead) }}">{{ $lead->title }}</a> <span class="badge">{{ $lead->stage->name() }}</span></p>
                @empty
                    <p class="muted">{{ __('crm.none') }}</p>
                @endforelse
            </section>
        @endcan
        @can('projects.view')
            <section class="panel">
                <div class="panel-head"><h2>{{ __('crm.nav.projects') }}</h2>@can('projects.edit')<a class="btn" href="{{ route('projects.create', ['company' => $company->id]) }}">{{ __('crm.projects.new') }}</a>@endcan</div>
                @forelse ($projects as $p)
                    <p class="line"><a href="{{ route('projects.show', $p) }}">{{ $p->name }}</a> <span class="badge">{{ __('crm.projects.statuses.' . $p->status) }}</span> <span class="muted">{{ $p->progress() }} %</span></p>
                @empty
                    <p class="muted">{{ __('crm.none') }}</p>
                @endforelse
            </section>
        @endcan
        @can('calendar.use')
            <section class="panel">
                <h2>{{ __('crm.dashboard.next_events') }}</h2>
                @forelse ($events as $event)
                    <p class="line"><span class="date">{{ $event->starts_at->format('d/m H:i') }}</span> {{ $event->title }}</p>
                @empty
                    <p class="muted">{{ __('crm.none') }}</p>
                @endforelse
            </section>
        @endcan
    </div>

    @include('partials.activities', ['relatedType' => 'company', 'relatedId' => $company->id, 'activities' => $activities, 'canEdit' => auth()->user()->can('companies.edit')])
</x-layouts.app>
