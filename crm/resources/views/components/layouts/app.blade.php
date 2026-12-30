@php
    $rtl = app()->getLocale() === 'ar';
    $user = auth()->user();
    $collapsed = request()->cookie(\App\Http\Controllers\Prefs\SidebarController::COOKIE) === 'collapsed';
    $logoLight = \App\Http\Controllers\BrandAssetController::url('logo-light.webp');
    $logoIcon = \App\Http\Controllers\BrandAssetController::url('icon-192.png');
    $notifications = \App\Services\Notifications::for($user);
    $initials = collect(preg_split('/\s+/u', trim((string) $user->name)) ?: [])->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('') ?: '?';
    // Menu : [route, motif de route actif, permission(s), icône, libellé]
    // Entrées « Site web » : une route à paramètre (site.index:type), active selon le type de contenu affiché.
    $siteOn = fn (array $types) => fn () => request()->routeIs('site.index', 'site.create', 'site.edit') && in_array(request()->route('type'), $types, true);
    $sections = [
        null => [
            ['dashboard', 'dashboard', null, 'dashboard', 'crm.nav.dashboard'],
        ],
        'crm.nav.crm' => [
            ['leads.index', 'leads.*', 'leads.view', 'leads', 'crm.nav.leads'],
            ['companies.index', ['companies.*', 'contacts.*'], 'companies.view', 'companies', 'crm.nav.companies'],
            ['calendar.index', 'calendar.*', 'calendar.use', 'calendar', 'crm.nav.calendar'],
            ['requests.index', 'requests.*', 'requests.manage', 'inbox', 'crm.nav.requests'],
        ],
        'crm.nav.sales' => [
            ['quotes.index', 'quotes.*', 'quotes.view', 'quotes', 'crm.nav.quotes'],
            ['invoices.index', 'invoices.*', 'invoices.view', 'invoices', 'crm.nav.invoices'],
            ['recurring.index', 'recurring.*', 'recurring.manage', 'repeat', 'crm.nav.recurring'],
            ['hosting.index', 'hosting.*', 'hosting.manage', 'server', 'crm.nav.hosting'],
            ['reminders.index', 'reminders.*', 'invoices.edit', 'mail', 'crm.nav.reminders'],
            ['exports.index', 'exports.*', 'invoices.view', 'export', 'crm.nav.exports'],
            ['products.index', 'products.*', 'products.view', 'products', 'crm.nav.products'],
        ],
        'crm.nav.projects_section' => [
            ['projects.index', ['projects.*', 'tasks.edit'], 'projects.view', 'projects', 'crm.nav.projects'],
            ['tasks.mine', 'tasks.mine', 'projects.view', 'tasks', 'crm.nav.my_tasks'],
        ],
        'crm.nav.purchasing' => [
            ['suppliers.index', 'suppliers.*', 'suppliers.view', 'truck', 'crm.nav.suppliers'],
            ['purchase-orders.index', 'purchase-orders.*', 'suppliers.view', 'cart', 'crm.nav.purchase_orders'],
            ['supplier-invoices.index', 'supplier-invoices.*', 'supplier-invoices.edit', 'receipt', 'crm.nav.supplier_invoices'],
            ['recurring-costs.index', 'recurring-costs.*', 'supplier-invoices.edit', 'repeat', 'crm.nav.recurring_costs'],
        ],
        'crm.nav.site' => [
            ['site.index:realisations', $siteOn(['realisations', 'project-categories']), 'site.manage', 'image', 'crm.nav.site_realisations'],
            ['site.index:services', $siteOn(['services']), 'site.manage', 'layers', 'crm.nav.site_services'],
            ['site.index:certifications', $siteOn(['certifications']), 'site.manage', 'award', 'crm.nav.site_certifications'],
            ['site.index:blog', $siteOn(['blog', 'blog-categories']), 'site.manage', 'pen', 'crm.nav.site_blog'],
            ['site.index:pages', $siteOn(['pages']), 'site.manage', 'file', 'crm.nav.site_pages'],
            ['site.messages.index', 'site.messages.*', 'site.manage', 'inbox', 'crm.nav.site_messages'],
            ['site.reviews.index', 'site.reviews.*', 'site.manage', 'heart', 'crm.nav.site_reviews'],
            ['site.settings', 'site.settings*', 'site.manage', 'globe', 'crm.nav.site_settings'],
        ],
        'crm.nav.admin' => [
            ['admin.users.index', 'admin.users.*', 'users.manage', 'users', 'crm.nav.users'],
            ['admin.settings.edit', 'admin.settings.*', 'settings.manage', 'settings', 'crm.nav.settings'],
            ['admin.tax-rates.index', 'admin.tax-rates.*', 'settings.manage', 'tax', 'crm.nav.tax_rates'],
            ['admin.currencies.index', 'admin.currencies.*', 'settings.manage', 'currencies', 'crm.nav.currencies'],
            ['admin.sequences.index', 'admin.sequences.*', 'settings.manage', 'sequences', 'crm.nav.sequences'],
            ['admin.audit.index', 'admin.audit.*', 'audit.view', 'audit', 'crm.nav.audit'],
        ],
        'crm.nav.resources' => [
            ['brand', 'brand', null, 'brand', 'crm.nav.brand'],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? __('crm.app') }} · {{ config('app.name') }}</title>
    @include('partials.head-brand')
</head>
<body @class(['app', 'side-collapsed' => $collapsed])>
<a class="skip" href="#main">{{ __('crm.skip') }}</a>
<aside class="side" id="side">
    <a class="side-brand" href="{{ route('dashboard') }}">
        @if ($logoLight)<img class="logo-full" src="{{ $logoLight }}" alt="Persomy" width="150" height="42">@else<span class="logo-full">Persomy</span>@endif
        @if ($logoIcon)<img class="logo-icon" src="{{ $logoIcon }}" alt="" width="36" height="36">@endif
        <span class="side-tag">CRM</span>
    </a>
    <nav aria-label="{{ __('crm.nav.main') }}" class="side-nav">
        @foreach ($sections as $sectionTitle => $items)
            @php($visible = array_filter($items, fn ($i) => $i[2] === null || $user->can($i[2])))
            @if ($visible)
                @if ($sectionTitle)<p class="nav-title">{{ __($sectionTitle) }}</p>@endif
                <ul>
                    @foreach ($visible as [$route, $pattern, , $icon, $label])
                        @php($on = $pattern instanceof \Closure ? $pattern() : request()->routeIs(...(array) $pattern))
                        @php([$routeName, $routeParam] = array_pad(explode(':', $route, 2), 2, null))
                        <li><a href="{{ $routeParam === null ? route($routeName) : route($routeName, $routeParam) }}" @class(['on' => $on]) @if ($on) aria-current="page" @endif title="{{ __($label) }}"><x-icon :name="$icon" /><span class="nav-label">{{ __($label) }}</span></a></li>
                    @endforeach
                </ul>
            @endif
        @endforeach
    </nav>
</aside>
<div class="side-backdrop" data-side-close hidden></div>
<div class="main-wrap">
    <header class="topbar">
        <form method="post" action="{{ route('prefs.sidebar') }}" class="topbar-toggle">@csrf
            <button class="icon-btn" type="submit" aria-controls="side" aria-expanded="{{ $collapsed ? 'false' : 'true' }}" data-side-toggle title="{{ __('crm.menu_toggle') }}"><x-icon name="sidebar" /><span class="sr-only">{{ __('crm.menu_toggle') }}</span></button>
        </form>
        <h1 class="page-title">{{ $title ?? '' }}</h1>
        <div class="topbar-end">
            <details class="dropdown" data-dropdown>
                <summary class="icon-btn" title="{{ __('crm.notifications.title') }}">
                    <x-icon name="bell" /><span class="sr-only">{{ __('crm.notifications.title') }} ({{ count($notifications) }})</span>
                    @if (count($notifications))<span class="dot-count" aria-hidden="true">{{ count($notifications) > 9 ? '9+' : count($notifications) }}</span>@endif
                </summary>
                <div class="dropdown-panel notif-panel">
                    <p class="dropdown-title">{{ __('crm.notifications.title') }}</p>
                    @forelse ($notifications as $n)
                        <a class="notif {{ $n['tone'] }}" href="{{ $n['url'] }}">
                            <span class="notif-icon"><x-icon :name="$n['icon']" :size="18" /></span>
                            <span><span class="notif-text">{{ $n['text'] }}</span>@if ($n['at'])<span class="notif-at">{{ $n['at']->diffForHumans() }}</span>@endif</span>
                        </a>
                    @empty
                        <p class="notif-empty"><x-icon name="check" /> {{ __('crm.notifications.empty') }}</p>
                    @endforelse
                </div>
            </details>
            <details class="dropdown" data-dropdown>
                <summary class="user-btn">
                    <span class="avatar" aria-hidden="true">{{ $initials }}</span>
                    <span class="user-name">{{ $user->name }}</span>
                    <x-icon name="chevron" :size="16" />
                </summary>
                <div class="dropdown-panel user-panel">
                    <div class="user-card">
                        <span class="avatar lg" aria-hidden="true">{{ $initials }}</span>
                        <div>
                            <p class="user-card-name">{{ $user->name }}</p>
                            <p class="user-card-mail" dir="ltr">{{ $user->email }}</p>
                            <p class="user-card-roles">{{ $user->getRoleNames()->map(fn ($r) => __('crm.roles.' . $r))->join(' · ') }}</p>
                        </div>
                    </div>
                    <a class="menu-item" href="{{ route('profile.edit') }}"><x-icon name="user" :size="18" /> {{ __('crm.user_menu.profile') }}</a>
                    <a class="menu-item" href="{{ route('profile.edit') }}#security"><x-icon name="shield" :size="18" /> {{ __('crm.user_menu.security') }}</a>
                    <a class="menu-item" href="{{ route('brand') }}"><x-icon name="brand" :size="18" /> {{ __('crm.nav.brand') }}</a>
                    <form method="post" action="{{ route('logout') }}">@csrf<button class="menu-item danger" type="submit"><x-icon name="logout" :size="18" /> {{ __('crm.logout') }}</button></form>
                </div>
            </details>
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
    @include('partials.made-with')
</div>
</body>
</html>
