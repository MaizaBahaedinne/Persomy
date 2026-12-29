@php($rtl = app()->getLocale() === 'ar')
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('crm.portal.title') }} · Persomy</title>
    <link rel="stylesheet" href="{{ asset('css/crm.css') }}?v=2">
</head>
<body class="portal">
<header class="portal-top">
    <p class="brand"><span class="brand-mark">P</span> Persomy <small>{{ __('crm.portal.title') }}</small></p>
    <form method="post" action="{{ route('portal.logout') }}">@csrf<button class="link" type="submit">{{ __('crm.logout') }}</button></form>
</header>
<main class="content narrow-content">
    <h1>{{ __('crm.portal.hello', ['name' => $contact->first_name ?: $contact->fullName()]) }}</h1>
    @if ($company)<p class="muted">{{ $company->name }}</p>@endif
    <section class="panel">
        <h2>{{ __('crm.portal.coming_title') }}</h2>
        <p>{{ __('crm.portal.coming') }}</p>
    </section>
    <section class="panel">
        <h2>{{ __('crm.portal.your_details') }}</h2>
        <dl class="facts">
            <dt>{{ __('crm.fields.name') }}</dt><dd>{{ $contact->fullName() }}</dd>
            <dt>{{ __('crm.fields.email') }}</dt><dd dir="ltr">{{ $account->email }}</dd>
            @if ($contact->phone)<dt>{{ __('crm.companies.phone') }}</dt><dd dir="ltr">{{ $contact->phone }}</dd>@endif
        </dl>
    </section>
</main>
</body>
</html>
