<x-layouts.app :title="__('site.reviews.edit')">
    <form method="post" action="{{ route('site.reviews.update', $review->id) }}" class="stack">
        @csrf @method('put')
        <fieldset class="panel">
            <legend>{{ __('site.reviews.review') }}</legend>
            <p>@include('site.reviews.stars', ['rating' => $review->rating])</p>
            <blockquote class="pre" lang="{{ $review->locale }}" dir="auto">{{ $review->body }}</blockquote>
            <p class="help">{{ __('site.reviews.body_locked') }}</p>
            @if ($project)<p class="muted small"><a href="{{ route('projects.show', $project) }}">{{ $project->code }} · {{ $project->name }}</a></p>@endif
        </fieldset>
        <fieldset class="panel">
            <legend>{{ __('site.reviews.display') }}</legend>
            <div class="grid-2">
                <div class="field"><label for="author_name">{{ __('site.reviews.author_name') }}</label><input id="author_name" name="author_name" maxlength="120" required value="{{ old('author_name', $review->author_name) }}"></div>
                <div class="field"><label for="author_role">{{ __('site.reviews.author_role') }}</label><input id="author_role" name="author_role" maxlength="120" value="{{ old('author_role', $review->author_role) }}"></div>
                <div class="field"><label for="company_name">{{ __('site.reviews.company_name') }}</label><input id="company_name" name="company_name" maxlength="150" value="{{ old('company_name', $review->company_name) }}"></div>
                <div class="field"><label for="sort_order">{{ __('site.fields.sort_order') }}</label><input id="sort_order" name="sort_order" type="number" min="-1000" max="1000" value="{{ old('sort_order', $review->sort_order) }}"></div>
            </div>
        </fieldset>
        <p><button class="btn primary" type="submit">{{ __('crm.save') }}</button> <a class="btn" href="{{ route('site.reviews.index') }}">{{ __('crm.cancel') }}</a></p>
    </form>
</x-layouts.app>
