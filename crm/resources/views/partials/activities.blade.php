<section class="panel">
    <h2>{{ __('crm.activities.title') }}</h2>
    @if ($canEdit)
        <form method="post" action="{{ route('activities.store') }}" class="activity-form">
            @csrf
            <input type="hidden" name="related_type" value="{{ $relatedType }}">
            <input type="hidden" name="related_id" value="{{ $relatedId }}">
            <div class="grid-3">
                <div class="field"><label for="act-type">{{ __('crm.activities.type') }}</label>
                    <select id="act-type" name="type">@foreach (\App\Models\Activity::TYPES as $t)<option value="{{ $t }}">{{ __('crm.activities.types.' . $t) }}</option>@endforeach</select></div>
                <div class="field span-2"><label for="act-subject">{{ __('crm.activities.subject') }}</label><input id="act-subject" name="subject" required maxlength="200"></div>
                <div class="field span-3"><label for="act-body">{{ __('crm.activities.body') }}</label><textarea id="act-body" name="body" rows="2" maxlength="10000"></textarea></div>
            </div>
            <p><button class="btn primary" type="submit">{{ __('crm.activities.add') }}</button></p>
        </form>
    @endif
    <ol class="timeline">
        @forelse ($activities as $a)
            <li>
                <p><span class="badge">{{ __('crm.activities.types.' . $a->type) }}</span> <strong>{{ $a->subject }}</strong>
                    <span class="muted">· {{ $a->happened_at->format('d/m/Y H:i') }} · {{ $a->user?->name ?? '—' }}</span></p>
                @if ($a->body)<p class="notes">{{ $a->body }}</p>@endif
                @if ($a->user_id === auth()->id() || auth()->user()->hasAnyRole(['super-admin', 'admin']))
                    <form method="post" action="{{ route('activities.destroy', $a) }}" data-confirm="{{ __('crm.confirm') }}">@csrf @method('delete')<button class="link" type="submit">{{ __('crm.delete') }}</button></form>
                @endif
            </li>
        @empty
            <li class="muted">{{ __('crm.activities.empty') }}</li>
        @endforelse
    </ol>
</section>
