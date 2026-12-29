@php($rtl = app()->getLocale() === 'ar')
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? __('crm.login.title') }} · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/crm.css') }}?v=1">
</head>
<body class="guest">
<main class="guest-card">
    <p class="brand"><span class="brand-mark">P</span> Persomy <small>CRM</small></p>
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
</body>
</html>
