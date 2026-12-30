<x-layouts.app :title="__('crm.nav.site_reviews')">
    <div class="toolbar between">
        <nav class="tabs" aria-label="{{ __('site.status') }}">
            <a href="{{ route('site.reviews.index') }}" @class(['on' => $filter === null])>{{ __('crm.all') }} <span class="count">{{ $total }}</span></a>
            <a href="{{ route('site.reviews.index', ['status' => 'pending']) }}" @class(['on' => $filter === 'pending'])>{{ __('site.reviews.pending') }} <span class="count">{{ $pending }}</span></a>
            <a href="{{ route('site.reviews.index', ['status' => 'published']) }}" @class(['on' => $filter === 'published'])>{{ __('site.reviews.published') }} <span class="count">{{ $total - $pending }}</span></a>
        </nav>
    </div>
    <p class="help">{{ __('site.reviews.intro') }}</p>
    @forelse ($reviews as $review)
        <article class="panel review-item">
            <div class="panel-head">
                <div>
                    @include('site.reviews.stars', ['rating' => $review->rating])
                    <strong>{{ $review->author_name }}</strong>@if ($review->author_role)<span class="muted"> · {{ $review->author_role }}</span>@endif @if ($review->company_name)<span class="muted"> · {{ $review->company_name }}</span>@endif
                </div>
                <span @class(['badge', 'ok' => $review->is_published, 'warn' => !$review->is_published])>{{ $review->is_published ? __('site.reviews.published') : __('site.reviews.pending') }}</span>
            </div>
            <blockquote class="pre" lang="{{ $review->locale }}" dir="auto">{{ $review->body }}</blockquote>
            <p class="muted small">{{ __('site.reviews.received', ['date' => $review->created_at?->format('d/m/Y')]) }}@if ($p = $review->crmProject()) · <a href="{{ route('projects.show', $p) }}">{{ $p->code }} · {{ $p->name }}</a>@endif @unless ($review->project_id) · {{ __('site.reviews.home_only') }}@endunless</p>
            <div class="toolbar">
                <form method="post" action="{{ route('site.reviews.toggle', $review->id) }}">@csrf<button @class(['btn', 'primary' => !$review->is_published]) type="submit">{{ $review->is_published ? __('site.reviews.unpublish') : __('site.reviews.publish') }}</button></form>
                <a class="btn" href="{{ route('site.reviews.edit', $review->id) }}">{{ __('crm.edit') }}</a>
                <form method="post" action="{{ route('site.reviews.destroy', $review->id) }}" data-confirm="{{ __('site.reviews.confirm_delete') }}">@csrf @method('delete')<button class="btn danger" type="submit">{{ __('crm.delete') }}</button></form>
            </div>
        </article>
    @empty
        <p class="panel muted">{{ __('site.reviews.empty') }}</p>
    @endforelse
</x-layouts.app>
