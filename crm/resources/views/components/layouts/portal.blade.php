@props(['title' => null])
@php($rtl = app()->getLocale() === 'ar')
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
    @php($logo = \App\Http\Controllers\BrandAssetController::url('logo-light.webp'))
    <a class="portal-brand" href="{{ route('portal.home') }}">@if ($logo)<img src="{{ $logo }}" alt="Persomy" width="140" height="39">@else<strong>Persomy</strong>@endif <span class="side-tag">{{ __('crm.portal.title') }}</span></a>
    <nav aria-label="{{ __('crm.nav.main') }}" class="portal-nav">
        <a href="{{ route('portal.home') }}" @if (request()->routeIs('portal.home')) aria-current="page" @endif>{{ __('crm.portal.home') }}</a>
        <a href="{{ route('portal.quotes') }}" @if (request()->routeIs('portal.quotes*')) aria-current="page" @endif>{{ __('crm.portal.quotes') }}</a>
        <a href="{{ route('portal.invoices') }}" @if (request()->routeIs('portal.invoices*')) aria-current="page" @endif>{{ __('crm.portal.invoices') }}</a>
        <a href="{{ route('portal.projects') }}" @if (request()->routeIs('portal.projects*')) aria-current="page" @endif>{{ __('crm.portal.projects') }}</a>
    </nav>
    <form method="post" action="{{ route('portal.logout') }}">@csrf<button class="link" type="submit">{{ __('crm.logout') }}</button></form>
</header>
<main id="main" class="content narrow-content">
    @if (session('status'))<div class="alert ok" role="status">{{ session('status') }}</div>@endif
    @if ($errors->any())
        <div class="alert err" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    {{ $slot }}
</main>
@include('partials.made-with')
</body>
</html>
