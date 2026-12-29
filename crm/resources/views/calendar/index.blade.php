@php($rtl = app()->getLocale() === 'ar')
<x-layouts.app :title="__('crm.nav.calendar')">
    <div class="toolbar between">
        <nav class="month-nav" aria-label="{{ __('crm.calendar.months') }}">
            <a class="btn" href="{{ route('calendar.index', array_filter(['m' => $month->subMonth()->format('Y-m'), 'user' => request('user')])) }}" aria-label="{{ __('crm.calendar.previous') }}">{{ $rtl ? '→' : '←' }}</a>
            <h2>{{ $month->locale(app()->getLocale())->isoFormat('MMMM YYYY') }}</h2>
            <a class="btn" href="{{ route('calendar.index', array_filter(['m' => $month->addMonth()->format('Y-m'), 'user' => request('user')])) }}" aria-label="{{ __('crm.calendar.next') }}">{{ $rtl ? '←' : '→' }}</a>
            <a class="btn" href="{{ route('calendar.index', array_filter(['user' => request('user')])) }}">{{ __('crm.calendar.today') }}</a>
        </nav>
        <div class="actions">
            @if ($users->isNotEmpty())
                <form method="get" class="filters">
                    <input type="hidden" name="m" value="{{ $month->format('Y-m') }}">
                    <label for="user" class="sr-only">{{ __('crm.audit.user') }}</label>
                    <select id="user" name="user" data-autosubmit><option value="">{{ __('crm.calendar.everyone') }}</option>@foreach ($users as $id => $n)<option value="{{ $id }}" @selected($who === $id)>{{ $n }}</option>@endforeach</select>
                    <button class="btn" type="submit">{{ __('crm.filter') }}</button>
                </form>
            @endif
            <a class="btn primary" href="{{ route('calendar.create') }}">{{ __('crm.calendar.new') }}</a>
        </div>
    </div>

    <div class="month" role="table" aria-label="{{ $month->locale(app()->getLocale())->isoFormat('MMMM YYYY') }}">
        <div class="month-head" role="row">
            @foreach (range(0, 6) as $i)<span role="columnheader">{{ $month->startOfWeek(\Carbon\CarbonImmutable::MONDAY)->addDays($i)->locale(app()->getLocale())->isoFormat('ddd') }}</span>@endforeach
        </div>
        @foreach (array_chunk($days, 7, true) as $week)
            <div class="month-row" role="row">
                @foreach ($week as $key => $day)
                    <div role="cell" @class(['day', 'other' => !$day['date']->isSameMonth($month), 'today' => $day['date']->isToday()])>
                        <a class="day-num" href="{{ route('calendar.create', ['date' => $key]) }}" aria-label="{{ __('crm.calendar.new') }} {{ $day['date']->format('d/m/Y') }}">{{ $day['date']->day }}</a>
                        @foreach ($day['events'] as $e)
                            <a class="ev" href="{{ route('calendar.edit', $e) }}">@unless ($e->all_day)<span dir="ltr">{{ $e->starts_at->format('H:i') }}</span> @endunless{{ $e->title }}@if (!$who && $users->isNotEmpty()) <span class="muted">· {{ $e->user?->name }}</span>@endif</a>
                        @endforeach
                        @foreach ($day['deadlines'] as $l)
                            <a class="ev deadline" href="{{ route('leads.show', $l) }}">↻ {{ $l->title }}</a>
                        @endforeach
                        @foreach ($day['milestones'] as $ms)
                            <a class="ev milestone" href="{{ route('projects.show', ['project' => $ms->project_id, 'tab' => 'milestones']) }}">⚑ {{ $ms->title }} <span class="muted">· {{ $ms->project->name }}</span></a>
                        @endforeach
                        @foreach ($day['tasks'] as $t)
                            <a class="ev task" href="{{ route('tasks.edit', [$t->project_id, $t]) }}">☐ {{ $t->title }}</a>
                        @endforeach
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>

    <div class="cols">
        <section class="panel">
            <h2>{{ __('crm.calendar.upcoming') }}</h2>
            @forelse ($upcoming as $e)
                <p class="line"><span class="date" dir="ltr">{{ $e->starts_at->format('d/m') }}@unless ($e->all_day) {{ $e->starts_at->format('H:i') }}@endunless</span> <a href="{{ route('calendar.edit', $e) }}">{{ $e->title }}</a>@if ($e->location) <span class="muted">· {{ $e->location }}</span>@endif</p>
            @empty
                <p class="muted">{{ __('crm.none') }}</p>
            @endforelse
        </section>
        <section class="panel">
            <h2>{{ __('crm.calendar.feed') }}</h2>
            <p class="help">{{ __('crm.calendar.feed_help') }}</p>
            @if ($feedUrl)
                <p><input class="copy" readonly value="{{ $feedUrl }}" dir="ltr" aria-label="{{ __('crm.calendar.feed') }}" data-select></p>
            @endif
            <form method="post" action="{{ route('calendar.ical-token') }}" @if ($feedUrl) data-confirm="{{ __('crm.calendar.feed_confirm') }}" @endif>
                @csrf<button class="btn" type="submit">{{ $feedUrl ? __('crm.calendar.feed_regenerate') : __('crm.calendar.feed_create') }}</button>
            </form>
        </section>
    </div>
</x-layouts.app>
