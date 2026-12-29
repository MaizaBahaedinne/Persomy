<x-layouts.app :title="$event->exists ? $event->title : __('crm.calendar.new')">
    @php($related = old('related', $event->related_type ? $event->related_type . ':' . $event->related_id : ''))
    <form method="post" action="{{ $event->exists ? route('calendar.update', $event) : route('calendar.store') }}" class="panel stack narrow">
        @csrf @if ($event->exists) @method('put') @endif
        <div class="grid-2">
            <div class="field span-2"><label for="title">{{ __('crm.calendar.title_field') }}</label><input id="title" name="title" value="{{ old('title', $event->title) }}" required maxlength="200"></div>
            <div class="field"><label for="starts_at">{{ __('crm.calendar.starts') }}</label><input id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at', $event->starts_at?->format('Y-m-d\TH:i')) }}" required></div>
            <div class="field"><label for="ends_at">{{ __('crm.calendar.ends') }}</label><input id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at', $event->ends_at?->format('Y-m-d\TH:i')) }}" required></div>
            <div class="check span-2"><input type="hidden" name="all_day" value="0"><input id="all_day" name="all_day" type="checkbox" value="1" @checked(old('all_day', $event->all_day))><label for="all_day">{{ __('crm.calendar.all_day') }}</label></div>
            <div class="field span-2"><label for="location">{{ __('crm.calendar.location') }}</label><input id="location" name="location" value="{{ old('location', $event->location) }}" maxlength="200"></div>
            <div class="field span-2"><label for="related">{{ __('crm.calendar.related') }}</label>
                <select id="related" name="related">
                    <option value="">—</option>
                    @if ($companies->isNotEmpty())<optgroup label="{{ __('crm.nav.companies') }}">@foreach ($companies as $id => $name)<option value="company:{{ $id }}" @selected($related === 'company:' . $id)>{{ $name }}</option>@endforeach</optgroup>@endif
                    @if ($leads->isNotEmpty())<optgroup label="{{ __('crm.nav.leads') }}">@foreach ($leads as $id => $name)<option value="lead:{{ $id }}" @selected($related === 'lead:' . $id)>{{ $name }}</option>@endforeach</optgroup>@endif
                </select></div>
            @if ($users->isNotEmpty())
                <div class="field span-2"><label for="user_id">{{ __('crm.calendar.owner') }}</label>
                    <select id="user_id" name="user_id">@foreach ($users as $id => $n)<option value="{{ $id }}" @selected((int) old('user_id', $event->user_id) === $id)>{{ $n }}</option>@endforeach</select></div>
            @endif
            <div class="field span-2"><label for="description">{{ __('crm.calendar.description') }}</label><textarea id="description" name="description" rows="4" maxlength="5000">{{ old('description', $event->description) }}</textarea></div>
        </div>
        <p><button class="btn primary" type="submit">{{ __('crm.save') }}</button> <a class="btn" href="{{ route('calendar.index') }}">{{ __('crm.cancel') }}</a></p>
    </form>
    @if ($event->exists)
        <form method="post" action="{{ route('calendar.destroy', $event) }}" class="narrow" data-confirm="{{ __('crm.confirm') }}">@csrf @method('delete')<button class="btn danger" type="submit">{{ __('crm.delete') }}</button></form>
    @endif
</x-layouts.app>
