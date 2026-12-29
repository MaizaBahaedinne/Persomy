@php($rtl = app()->getLocale() === 'ar')
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? __('crm.app') }} · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/crm.css') }}?v=3">
    <script src="{{ asset('js/crm.js') }}?v=3" defer></script>
</head>
<body class="app">
<a class="skip" href="#main">{{ __('crm.skip') }}</a>
<aside class="side" id="side">
    <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">P</span> Persomy <small>CRM</small></a>
    <nav aria-label="{{ __('crm.nav.main') }}">
        <ul>
            <li><a href="{{ route('dashboard') }}" @class(['on' => request()->routeIs('dashboard')])>{{ __('crm.nav.dashboard') }}</a></li>
        </ul>
        @canany(['companies.view', 'leads.view', 'calendar.use'])
            <p class="nav-title">{{ __('crm.nav.crm') }}</p>
            <ul>
                @can('leads.view')<li><a href="{{ route('leads.index') }}" @class(['on' => request()->routeIs('leads.*')])>{{ __('crm.nav.leads') }}</a></li>@endcan
                @can('companies.view')<li><a href="{{ route('companies.index') }}" @class(['on' => request()->routeIs('companies.*', 'contacts.*')])>{{ __('crm.nav.companies') }}</a></li>@endcan
                @can('calendar.use')<li><a href="{{ route('calendar.index') }}" @class(['on' => request()->routeIs('calendar.*')])>{{ __('crm.nav.calendar') }}</a></li>@endcan
            </ul>
        @endcanany
        @canany(['quotes.view', 'products.view', 'invoices.view'])
            <p class="nav-title">{{ __('crm.nav.sales') }}</p>
            <ul>
                @can('quotes.view')<li><a href="{{ route('quotes.index') }}" @class(['on' => request()->routeIs('quotes.*')])>{{ __('crm.nav.quotes') }}</a></li>@endcan
                @can('invoices.view')<li><a href="{{ route('invoices.index') }}" @class(['on' => request()->routeIs('invoices.*')])>{{ __('crm.nav.invoices') }}</a></li>@endcan
                @can('products.view')<li><a href="{{ route('products.index') }}" @class(['on' => request()->routeIs('products.*')])>{{ __('crm.nav.products') }}</a></li>@endcan
            </ul>
        @endcanany
        @canany(['users.manage', 'settings.manage', 'audit.view'])
            <p class="nav-title">{{ __('crm.nav.admin') }}</p>
            <ul>
                @can('users.manage')<li><a href="{{ route('admin.users.index') }}" @class(['on' => request()->routeIs('admin.users.*')])>{{ __('crm.nav.users') }}</a></li>@endcan
                @can('settings.manage')
                    <li><a href="{{ route('admin.settings.edit') }}" @class(['on' => request()->routeIs('admin.settings.*')])>{{ __('crm.nav.settings') }}</a></li>
                    <li><a href="{{ route('admin.tax-rates.index') }}" @class(['on' => request()->routeIs('admin.tax-rates.*')])>{{ __('crm.nav.tax_rates') }}</a></li>
                    <li><a href="{{ route('admin.currencies.index') }}" @class(['on' => request()->routeIs('admin.currencies.*')])>{{ __('crm.nav.currencies') }}</a></li>
                    <li><a href="{{ route('admin.sequences.index') }}" @class(['on' => request()->routeIs('admin.sequences.*')])>{{ __('crm.nav.sequences') }}</a></li>
                @endcan
                @can('audit.view')<li><a href="{{ route('admin.audit.index') }}" @class(['on' => request()->routeIs('admin.audit.*')])>{{ __('crm.nav.audit') }}</a></li>@endcan
            </ul>
        @endcanany
    </nav>
</aside>
<div class="main-wrap">
    <header class="top">
        <button class="menu-btn" type="button" aria-controls="side" aria-expanded="false" data-menu>{{ __('crm.menu') }}</button>
        <h1 class="page-title">{{ $title ?? '' }}</h1>
        <div class="top-user">
            <a href="{{ route('profile.edit') }}">{{ auth()->user()->name }}</a>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="link" type="submit">{{ __('crm.logout') }}</button></form>
        </div>
    </header>
    <main id="main" class="content">
        @if (session('status'))<div class="alert ok" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())
            <div class="alert err" role="alert">
                <p>{{ __('crm.form_errors') }}</p>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        {{ $slot }}
    </main>
</div>
</body>
</html>
