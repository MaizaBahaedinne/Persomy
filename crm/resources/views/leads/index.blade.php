<x-layouts.app :title="__('crm.nav.leads')">
    <div class="toolbar between">
        <p class="stat"><strong>{{ $openCount }}</strong> {{ __('crm.dashboard.open_leads') }}
            @if ($weighted > 0) · {{ __('crm.leads.weighted') }} <strong dir="ltr">{{ number_format($weighted, 3, ',', ' ') }} TND</strong>@endif</p>
        <div class="actions">
            <a class="btn" href="{{ route('leads.index', $mine ? [] : ['mine' => 1]) }}">{{ $mine ? __('crm.leads.all_leads') : __('crm.leads.my_leads') }}</a>
            @can('leads.edit')
                <form method="post" action="{{ route('leads.import-site') }}">@csrf<button class="btn" type="submit">{{ __('crm.leads.import_site') }}</button></form>
                <a class="btn primary" href="{{ route('leads.create') }}">{{ __('crm.leads.new') }}</a>
            @endcan
        </div>
    </div>
    <div class="board">
        @foreach ($stages as $stage)
            @php($items = $leads[$stage->id] ?? collect())
            <section @class(['column', 'won' => $stage->kind === 'won', 'lost' => $stage->kind === 'lost']) aria-labelledby="stage-{{ $stage->id }}">
                <h2 id="stage-{{ $stage->id }}">{{ $stage->name() }} <span class="count">{{ $items->count() }}</span></h2>
                @if ($stage->isClosed())<p class="help">{{ __('crm.leads.last_30_days') }}</p>@endif
                @foreach ($items as $lead)
                    <article class="card">
                        <h3><a href="{{ route('leads.show', $lead) }}">{{ $lead->title }}</a></h3>
                        <p class="muted">{{ $lead->displayCompany() ?? $lead->displayContact() ?? '—' }}</p>
                        <p class="meta">
                            @if ($lead->source === 'website')<span class="badge">{{ __('crm.leads.sources.website') }}</span>@endif
                            @if ($lead->budget)<span dir="ltr">{{ number_format((float) $lead->budget, 0, ',', ' ') }} {{ $lead->currency }}</span>@endif
                            @if ($lead->next_action_on)<span @class(['date', 'late' => $lead->next_action_on->isPast() && !$lead->next_action_on->isToday()])>↻ {{ $lead->next_action_on->format('d/m') }}</span>@endif
                        </p>
                        @if (!$stage->isClosed())
                            @can('leads.edit')
                                <form method="post" action="{{ route('leads.move', $lead) }}" class="move">
                                    @csrf @method('patch')
                                    <label class="sr-only" for="move-{{ $lead->id }}">{{ __('crm.leads.move_to') }}</label>
                                    <select id="move-{{ $lead->id }}" name="stage_id" data-autosubmit>
                                        @foreach ($stages->where('kind', '!=', 'lost') as $s)<option value="{{ $s->id }}" @selected($s->id === $stage->id)>{{ $s->name() }}</option>@endforeach
                                    </select>
                                    <button class="btn small" type="submit">{{ __('crm.leads.move') }}</button>
                                </form>
                            @endcan
                        @endif
                    </article>
                @endforeach
            </section>
        @endforeach
    </div>
</x-layouts.app>
