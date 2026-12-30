{{-- Polices, styles, favicon et script communs aux gabarits (marque du site vitrine). --}}
@php($fav = \App\Http\Controllers\BrandAssetController::url('favicon-32.png'))
@php($touch = \App\Http\Controllers\BrandAssetController::url('apple-touch-icon.png'))
<meta name="theme-color" content="#402371">
@if ($fav)<link rel="icon" type="image/png" sizes="32x32" href="{{ $fav }}">@endif
@if ($touch)<link rel="apple-touch-icon" href="{{ $touch }}">@endif
@foreach (['geist-latin.woff2', app()->getLocale() === 'ar' ? 'plex-arabic-400.woff2' : null] as $font)
    @if ($font && ($u = \App\Http\Controllers\BrandAssetController::url($font)))<link rel="preload" href="{{ $u }}" as="font" type="font/woff2" crossorigin>@endif
@endforeach
<link rel="stylesheet" href="{{ asset('css/crm.css') }}?v=13">
<script src="{{ asset('js/crm.js') }}?v=7" defer></script>
