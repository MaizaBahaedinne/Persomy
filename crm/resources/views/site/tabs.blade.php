{{-- Onglets entre un contenu et ses catégories (réalisations ↔ catégories, blog ↔ catégories). --}}
@php($groups = ['realisations' => ['realisations', 'project-categories'], 'project-categories' => ['realisations', 'project-categories'], 'blog' => ['blog', 'blog-categories'], 'blog-categories' => ['blog', 'blog-categories']])
@if (isset($groups[$def['type']]))
    <nav class="tabs" aria-label="{{ __('site.sections') }}">
        @foreach ($groups[$def['type']] as $t)
            <a href="{{ route('site.index', $t) }}" @class(['on' => $t === $def['type']]) @if ($t === $def['type']) aria-current="page" @endif>{{ __('site.types.' . $t . '.title') }}</a>
        @endforeach
    </nav>
@endif
