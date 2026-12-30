@props(['title' => null])
@php
    $rtl = app()->getLocale() === 'ar';
    $account = auth('client')->user()?->loadMissing('contact.company');
    $contact = $account?->contact;
    $displayName = $contact?->fullName() ?: ($account?->email ?? '');
    $initials = collect(preg_split('/\s+/u', trim((string) $displayName)) ?: [])->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('') ?: '?';
    $notifications = $account ? \App\Services\PortalNotifications::for($account) : [];
    $nav = [
        ['portal.home', 'portal.home', 'home', 'crm.portal.home'],
        ['portal.projects', 'portal.projects*', 'projects', 'crm.portal.projects'],
        ['portal.requests', 'portal.requests*', 'inbox', 'crm.portal.requests'],
        ['portal.quotes', 'portal.quotes*', 'quotes', 'crm.portal.quotes'],
        ['portal.invoices', 'portal.invoices*', 'invoices', 'crm.portal.invoices'],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ? $title . ' · ' : '' }}{{ __('crm.portal.title') }} · Persomy</title>
    @include('partials.head-brand')
</head>
<body class="portal">
<a class="skip" href="#main">{{ __('crm.skip') }}</a>
<header class="portal-top">
    <div class="portal-bar">
        @php($logo = \App\Http\Controllers\BrandAssetController::url('logo-light.webp'))
        <a class="portal-brand" href="{{ route('portal.home') }}">@if ($logo)<img src="{{ $logo }}" alt="Persomy" width="140" height="39">@else<strong>Persomy</strong>@endif <span class="side-tag">{{ __('crm.portal.title') }}</span></a>
        <nav aria-label="{{ __('crm.nav.main') }}" class="portal-nav">
            @foreach ($nav as [$route, $active, $icon, $label])
                <a href="{{ route($route) }}" @if (request()->routeIs($active)) aria-current="page" @endif><x-icon :name="$icon" :size="18" /> <span>{{ __($label) }}</span></a>
            @endforeach
        </nav>
        @if ($account)
            <div class="portal-actions">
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
                                <span class="notif-text">{{ $n['text'] }}</span>
                            </a>
                        @empty
                            <p class="notif-empty"><x-icon name="check" /> {{ __('crm.portal.notif.empty') }}</p>
                        @endforelse
                    </div>
                </details>
                <details class="dropdown" data-dropdown>
                    <summary class="user-btn">
                        <span class="avatar" aria-hidden="true">{{ $initials }}</span>
                        <span class="user-name">{{ $contact?->first_name ?: $displayName }}</span>
                        <x-icon name="chevron" :size="16" />
                    </summary>
                    <div class="dropdown-panel user-panel">
                        <div class="user-card">
                            <span class="avatar lg" aria-hidden="true">{{ $initials }}</span>
                            <div>
                                <p class="user-card-name">{{ $displayName }}</p>
                                <p class="user-card-mail" dir="ltr">{{ $account->email }}</p>
                                @if ($contact?->company)<p class="user-card-roles">{{ $contact->company->name }}</p>@endif
                            </div>
                        </div>
                        <a class="menu-item" href="{{ route('portal.account') }}"><x-icon name="user" :size="18" /> {{ __('crm.portal.account.title') }}</a>
                        <a class="menu-item" href="{{ route('portal.account') }}#security"><x-icon name="shield" :size="18" /> {{ __('crm.portal.account.security') }}</a>
                        <a class="menu-item" href="{{ route('portal.requests.create') }}"><x-icon name="mail" :size="18" /> {{ __('crm.portal.new_request') }}</a>
                        <form method="post" action="{{ route('portal.logout') }}">@csrf<button class="menu-item danger" type="submit"><x-icon name="logout" :size="18" /> {{ __('crm.logout') }}</button></form>
                    </div>
                </details>
            </div>
        @endif
    </div>
</header>
<main id="main" class="content narrow-content portal-main">
    @if (session('status'))<div class="alert ok" role="status">{{ session('status') }}</div>@endif
    @if ($errors->any())
        <div class="alert err" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    {{ $slot }}
</main>
@include('partials.made-with')
</body>
</html>
