<x-layouts.portal :title="$project->name">
    <p><a href="{{ route('portal.projects') }}">{{ app()->getLocale() === 'ar' ? '→' : '←' }} {{ __('crm.portal.projects') }}</a></p>
    <h1>{{ $project->name }}</h1>
    <section class="panel">
        <dl class="facts">
            <dt>{{ __('crm.quotes.status') }}</dt>
            <dd><span @class(['badge', 'ok' => $project->status === 'completed', 'warn' => $project->status === 'on_hold'])>{{ __('crm.projects.statuses.' . $project->status) }}</span></dd>
            @if ($project->start_date)<dt>{{ __('crm.projects.start_date') }}</dt><dd>{{ $project->start_date->format('d/m/Y') }}</dd>@endif
            @if ($project->due_date)<dt>{{ __('crm.projects.due_date') }}</dt><dd>{{ $project->due_date->format('d/m/Y') }}</dd>@endif
            <dt>{{ __('crm.projects.progress') }}</dt><dd class="progress-inline">@include('projects.progress')</dd>
        </dl>
        @if ($project->description)<p class="pre">{{ $project->description }}</p>@endif
    </section>
    <section class="panel">
        <h2>{{ __('crm.portal.milestones') }}</h2>
        @if ($project->milestones->isEmpty())
            <p class="muted">{{ __('crm.projects.no_milestones') }}</p>
        @else
            <ol class="milestones">
                @foreach ($project->milestones as $m)
                    <li>
                        <strong>{{ $m->title }}</strong>
                        @if ($m->completed_at)
                            <span class="badge ok">{{ __('crm.portal.milestone_done', ['date' => $m->completed_at->format('d/m/Y')]) }}</span>
                        @elseif ($m->due_date)
                            <span class="badge">{{ __('crm.portal.milestone_planned', ['date' => $m->due_date->format('d/m/Y')]) }}</span>
                        @else
                            <span class="badge">{{ __('crm.portal.milestone_upcoming') }}</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
    @if ($project->status === 'completed')
        <section class="panel" id="review">
            <h2>{{ __('crm.portal.review.title') }}</h2>
            @if ($review)
                <p>@include('site.reviews.stars', ['rating' => $review->rating])</p>
                <blockquote class="pre" dir="auto">{{ $review->body }}</blockquote>
                <p class="muted small">{{ $review->author_name }}@if ($review->author_role) · {{ $review->author_role }}@endif ·
                    <span @class(['badge', 'ok' => $review->is_published])>{{ $review->is_published ? __('crm.portal.review.published') : __('crm.portal.review.pending') }}</span></p>
            @else
                <p class="muted">{{ __('crm.portal.review.invite_text') }}</p>
                <form method="post" action="{{ route('portal.projects.review', $project) }}" class="stack">
                    @csrf
                    <fieldset class="rating-field">
                        <legend>{{ __('crm.portal.review.rating') }}</legend>
                        <div class="rating-input">
                            @for ($i = 5; $i >= 1; $i--)
                                <input type="radio" id="rating-{{ $i }}" name="rating" value="{{ $i }}" @checked((int) old('rating', 5) === $i) required>
                                <label for="rating-{{ $i }}" title="{{ __('site.reviews.rating_label', ['n' => $i]) }}"><span aria-hidden="true">★</span><span class="sr-only">{{ __('site.reviews.rating_label', ['n' => $i]) }}</span></label>
                            @endfor
                        </div>
                    </fieldset>
                    <div class="field"><label for="review-body">{{ __('crm.portal.review.body') }}</label><textarea id="review-body" name="body" rows="5" minlength="20" maxlength="1000" required>{{ old('body') }}</textarea>
                        <p class="help">{{ __('crm.portal.review.body_help') }}</p></div>
                    <div class="grid-2">
                        <div class="field"><label for="author_name">{{ __('crm.portal.review.author_name') }}</label><input id="author_name" name="author_name" maxlength="120" required value="{{ old('author_name', $account->contact->fullName()) }}"></div>
                        <div class="field"><label for="author_role">{{ __('crm.portal.review.author_role') }}</label><input id="author_role" name="author_role" maxlength="120" value="{{ old('author_role', $account->contact->job_title) }}"></div>
                    </div>
                    <label class="check"><input type="checkbox" name="consent" value="1" required @checked(old('consent'))> {{ __('crm.portal.review.consent', ['company' => $account->contact->company?->name ?? '']) }}</label>
                    <p><button class="btn primary" type="submit">{{ __('crm.portal.review.send') }}</button></p>
                </form>
            @endif
        </section>
    @endif
    <p><a class="btn" href="{{ route('portal.requests.create', ['project' => $project->id]) }}"><x-icon name="mail" :size="18" /> {{ __('crm.portal.ask_about_project') }}</a></p>
</x-layouts.portal>
