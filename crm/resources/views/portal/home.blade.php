<x-layouts.portal>
    <h1>{{ __('crm.portal.hello', ['name' => $contact->first_name ?: $contact->fullName()]) }}</h1>
    @if ($company)<p class="muted">{{ $company->name }}</p>@endif
    <section class="panel">
        <div class="panel-head"><h2>{{ __('crm.portal.quotes') }}</h2><a href="{{ route('portal.quotes') }}">{{ __('crm.portal.see_all') }}</a></div>
        @if ($openQuotes > 0)
            <p>{{ trans_choice('crm.portal.open_quotes', $openQuotes, ['n' => $openQuotes]) }}</p>
        @else
            <p class="muted">{{ __('crm.portal.no_open_quotes') }}</p>
        @endif
    </section>
    <section class="panel">
        <div class="panel-head"><h2>{{ __('crm.portal.projects') }}</h2><a href="{{ route('portal.projects') }}">{{ __('crm.portal.see_all') }}</a></div>
        @if ($openProjects > 0)
            <p>{{ trans_choice('crm.portal.open_projects', $openProjects, ['n' => $openProjects]) }}</p>
        @else
            <p class="muted">{{ __('crm.portal.no_open_projects') }}</p>
        @endif
    </section>
    <section class="panel">
        <h2>{{ __('crm.portal.your_details') }}</h2>
        <dl class="facts">
            <dt>{{ __('crm.fields.name') }}</dt><dd>{{ $contact->fullName() }}</dd>
            <dt>{{ __('crm.fields.email') }}</dt><dd dir="ltr">{{ $account->email }}</dd>
            @if ($contact->phone)<dt>{{ __('crm.companies.phone') }}</dt><dd dir="ltr">{{ $contact->phone }}</dd>@endif
        </dl>
    </section>
</x-layouts.portal>
