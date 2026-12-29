@php($rtl = app()->getLocale() === 'ar')
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? __('crm.login.title') }} · {{ config('app.name') }}</title>
    @include('partials.head-brand')
</head>
<body class="guest">
<main class="guest-card">
    @php($logo = \App\Http\Controllers\BrandAssetController::url('logo.webp'))
    <p class="guest-brand">@if ($logo)<img src="{{ $logo }}" alt="Persomy" width="190" height="53">@else<strong>Persomy</strong>@endif <span class="side-tag">CRM</span></p>
    @if (session('status'))<div class="alert ok" role="status">{{ session('status') }}</div>@endif
    @if ($errors->any())
        <div class="alert err" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    {{ $slot }}
    <form class="lang" method="post" action="{{ route('locale.guest') }}">
        @csrf
        @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
            <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}" @class(['link', 'on' => app()->getLocale() === $code])>{{ $label }}</button>
        @endforeach
    </form>
</main>
@include('partials.made-with')
</body>
</html>
