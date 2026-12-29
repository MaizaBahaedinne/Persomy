<x-layouts.app :title="__('crm.brand.title')">
    <p class="lead">{{ __('crm.brand.intro', ['site' => preg_replace('#^https?://#', '', config('app.site_url'))]) }}</p>

    <section class="panel" aria-labelledby="b-logos">
        <h2 id="b-logos">{{ __('crm.brand.logos') }}</h2>
        @if ($logos === [])
            <p class="muted">{{ __('crm.brand.no_logo') }}</p>
        @else
            <div class="brand-grid">
                @foreach ($logos as $logo)
                    <figure class="logo-card">
                        <div @class(['logo-stage', 'dark' => $logo['key'] === 'light'])><img src="{{ $logo['url'] }}" alt="{{ __('crm.brand.logo_names.' . $logo['key']) }}" loading="lazy"></div>
                        <figcaption>
                            <strong>{{ __('crm.brand.logo_names.' . $logo['key']) }}</strong>
                            <span class="muted">{{ __('crm.brand.logo_usage.' . $logo['key']) }}</span>
                            <span class="mono small" dir="ltr">{{ strtoupper(pathinfo($logo['file'], PATHINFO_EXTENSION)) }} · {{ $logo['w'] }} × {{ $logo['h'] }} px · {{ number_format($logo['size'] / 1024, 0) }} Ko</span>
                            <a class="btn small" href="{{ route('brand.asset', ['file' => $logo['file'], 'download' => 1]) }}"><x-icon name="download" :size="16" /> {{ __('crm.brand.download') }}</a>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        @endif
    </section>

    <section class="panel" aria-labelledby="b-colors">
        <h2 id="b-colors">{{ __('crm.brand.colors') }}</h2>
        @foreach ($colors as $group => $list)
            <h3>{{ __('crm.brand.color_groups.' . $group) }}</h3>
            <ul class="swatches">
                @foreach ($list as $key => [$hex, $var])
                    <li class="swatch">
                        <span class="swatch-chip c-{{ $key }}"></span>
                        <span class="swatch-body">
                            <strong>{{ __('crm.brand.color_names.' . $key) }}</strong>
                            <button type="button" class="copy-btn mono" data-copy="{{ $hex }}" title="{{ __('crm.brand.copy') }}" dir="ltr">{{ $hex }} <x-icon name="copy" :size="14" /></button>
                            <code class="muted small" dir="ltr">{{ $var }}</code>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endforeach
        <h3>{{ __('crm.brand.gradient') }}</h3>
        <div class="gradient-bar" aria-hidden="true"></div>
        <p class="mono small" dir="ltr"><button type="button" class="copy-btn mono" data-copy="linear-gradient(90deg, {{ $gradient[0] }}, {{ $gradient[1] }})">linear-gradient(90deg, {{ $gradient[0] }}, {{ $gradient[1] }}) <x-icon name="copy" :size="14" /></button></p>
        <p class="copy-status sr-only" role="status" aria-live="polite" data-copy-status data-copied="{{ __('crm.brand.copied') }}"></p>
    </section>

    <section class="panel" aria-labelledby="b-type">
        <h2 id="b-type">{{ __('crm.brand.typography') }}</h2>
        <div class="type-grid">
            <article class="type-card">
                <p class="type-meta"><strong>Unbounded</strong> · {{ __('crm.brand.fonts.unbounded') }}</p>
                <p class="type-sample f-display" lang="en">Persomy Digital Solutions</p>
                <p class="type-weights f-display" lang="en"><span class="w4">Aa</span> <span class="w6">Aa</span> <span class="w8">Aa</span></p>
            </article>
            <article class="type-card">
                <p class="type-meta"><strong>Geist</strong> · {{ __('crm.brand.fonts.geist') }}</p>
                <p class="type-sample f-body" lang="en">ABCDEFGHIJKLMNOPQRSTUVWXYZ<br>abcdefghijklmnopqrstuvwxyz<br>0123456789 € % &amp; @</p>
                <p class="type-weights f-body" lang="en"><span class="w4">Regular</span> <span class="w6">Semibold</span> <span class="w7">Bold</span></p>
            </article>
            <article class="type-card">
                <p class="type-meta"><strong>Geist Mono</strong> · {{ __('crm.brand.fonts.mono') }}</p>
                <p class="type-sample mono" dir="ltr">DEV-2027-0001<br>1 234,500 TND</p>
            </article>
            <article class="type-card" lang="ar" dir="rtl">
                <p class="type-meta"><strong>IBM Plex Sans Arabic</strong> · {{ __('crm.brand.fonts.arabic') }}</p>
                <p class="type-sample f-arabic">أ ب ت ث ج ح خ د ذ ر ز س ش ص ض ط ظ ع غ ف ق ك ل م ن ه و ي<br>٠١٢٣٤٥٦٧٨٩</p>
                <p class="type-weights f-arabic"><span class="w4">عادي</span> <span class="w6">متوسط</span> <span class="w7">عريض</span></p>
            </article>
        </div>
        <p class="help">{{ __('crm.brand.license') }} <a href="{{ route('brand.asset', ['file' => 'fonts-license.txt']) }}">SIL Open Font License 1.1</a></p>
    </section>
</x-layouts.app>
