<x-layouts.app :title="$lead->title">
    <div class="toolbar between">
        <p class="head-meta">
            <span @class(['badge', 'ok' => $lead->stage->kind === 'won'])>{{ $lead->stage->name() }}</span>
            <span class="muted">{{ __('crm.leads.sources.' . $lead->source) }} · {{ $lead->created_at->format('d/m/Y') }}</span>
        </p>
        <div class="actions">
            @can('calendar.use')<a class="btn" href="{{ route('calendar.create', ['related_type' => 'lead', 'related_id' => $lead->id]) }}">{{ __('crm.calendar.new') }}</a>@endcan
            @can('leads.edit')<a class="btn primary" href="{{ route('leads.edit', $lead) }}">{{ __('crm.edit') }}</a>@endcan
        </div>
    </div>
    <div class="cols">
        <section class="panel">
            <h2>{{ __('crm.leads.details') }}</h2>
            <dl class="facts">
                <dt>{{ __('crm.leads.company') }}</dt><dd>@if ($lead->company)<a href="{{ route('companies.show', $lead->company) }}">{{ $lead->company->name }}</a>@else{{ $lead->company_name ?? '—' }}@endif</dd>
                <dt>{{ __('crm.leads.contact') }}</dt><dd>{{ $lead->displayContact() ?? '—' }}</dd>
                <dt>{{ __('crm.fields.email') }}</dt><dd dir="ltr">@if ($lead->email)<a href="mailto:{{ $lead->email }}">{{ $lead->email }}</a>@else—@endif</dd>
                <dt>{{ __('crm.companies.phone') }}</dt><dd dir="ltr">{{ $lead->phone ?? '—' }}</dd>
                <dt>{{ __('crm.leads.budget') }}</dt><dd dir="ltr">{{ $lead->budget ? number_format((float) $lead->budget, 3, ',', ' ') . ' ' . $lead->currency : '—' }}</dd>
                <dt>{{ __('crm.leads.probability') }}</dt><dd>{{ $lead->probability }} %</dd>
                <dt>{{ __('crm.leads.next_action') }}</dt><dd>{{ $lead->next_action_on?->format('d/m/Y') ?? '—' }}</dd>
                <dt>{{ __('crm.companies.owner') }}</dt><dd>{{ $lead->owner?->name ?? '—' }}</dd>
                @if ($lead->lost_reason)<dt>{{ __('crm.leads.lost_reason') }}</dt><dd>{{ $lead->lost_reason }}</dd>@endif
            </dl>
            @if ($lead->need)<h3>{{ __('crm.leads.need') }}</h3><p class="notes">{{ $lead->need }}</p>@endif
        </section>
        @can('leads.edit')
            @unless ($lead->stage->isClosed())
                <section class="panel stack">
                    <h2>{{ __('crm.leads.progress') }}</h2>
                    <form method="post" action="{{ route('leads.move', $lead) }}" class="stack">
                        @csrf @method('patch')
                        <div class="field"><label for="stage_id">{{ __('crm.leads.move_to') }}</label>
                            <select id="stage_id" name="stage_id">@foreach ($stages->where('kind', 'open') as $s)<option value="{{ $s->id }}" @selected($s->id === $lead->stage_id)>{{ $s->name() }} ({{ $s->probability }} %)</option>@endforeach</select></div>
                        <button class="btn" type="submit">{{ __('crm.leads.move') }}</button>
                    </form>
                    <form method="post" action="{{ route('leads.convert', $lead) }}" class="stack">
                        @csrf
                        <h3>{{ __('crm.leads.convert') }}</h3>
                        <p class="help">{{ __('crm.leads.convert_help') }}</p>
                        <div class="field"><label for="company_id">{{ __('crm.leads.existing_company') }}</label>
                            <select id="company_id" name="company_id"><option value="">{{ $lead->company ? $lead->company->name : __('crm.leads.create_company', ['name' => $lead->company_name ?: $lead->contact_name ?: $lead->title]) }}</option>
                                @foreach ($companies as $id => $name)@if ($id !== $lead->company_id)<option value="{{ $id }}">{{ $name }}</option>@endif @endforeach</select></div>
                        <button class="btn primary" type="submit">{{ __('crm.leads.convert') }}</button>
                    </form>
                    @php($lost = $stages->firstWhere('kind', 'lost'))
                    @if ($lost)
                        <form method="post" action="{{ route('leads.move', $lead) }}" class="stack">
                            @csrf @method('patch')
                            <input type="hidden" name="stage_id" value="{{ $lost->id }}">
                            <div class="field"><label for="lost_reason">{{ __('crm.leads.lost_reason') }}</label><input id="lost_reason" name="lost_reason" maxlength="300" required></div>
                            <button class="btn danger" type="submit">{{ __('crm.leads.mark_lost') }}</button>
                        </form>
                    @endif
                </section>
            @endunless
        @endcan
    </div>
    @include('partials.activities', ['relatedType' => 'lead', 'relatedId' => $lead->id, 'activities' => $activities, 'canEdit' => auth()->user()->can('leads.edit')])
</x-layouts.app>
