<x-layouts.app :title="$lead->exists ? $lead->title : __('crm.leads.new')">
    <form method="post" action="{{ $lead->exists ? route('leads.update', $lead) : route('leads.store') }}" class="panel stack">
        @csrf @if ($lead->exists) @method('put') @endif
        <div class="grid-2">
            <div class="field span-2"><label for="title">{{ __('crm.leads.title_field') }}</label><input id="title" name="title" value="{{ old('title', $lead->title) }}" required maxlength="200"></div>
            <div class="field"><label for="company_id">{{ __('crm.leads.existing_company') }}</label>
                <select id="company_id" name="company_id"><option value="">—</option>@foreach ($companies as $id => $name)<option value="{{ $id }}" @selected((int) old('company_id', $lead->company_id) === $id)>{{ $name }}</option>@endforeach</select></div>
            <div class="field"><label for="company_name">{{ __('crm.leads.company_name') }}</label><input id="company_name" name="company_name" value="{{ old('company_name', $lead->company_name) }}" maxlength="150"><p class="help">{{ __('crm.leads.company_name_help') }}</p></div>
            <div class="field"><label for="contact_name">{{ __('crm.leads.contact') }}</label><input id="contact_name" name="contact_name" value="{{ old('contact_name', $lead->contact_name) }}" maxlength="150"></div>
            <div class="field"><label for="email">{{ __('crm.fields.email') }}</label><input id="email" name="email" type="email" value="{{ old('email', $lead->email) }}" maxlength="150" dir="ltr"></div>
            <div class="field"><label for="phone">{{ __('crm.companies.phone') }}</label><input id="phone" name="phone" value="{{ old('phone', $lead->phone) }}" maxlength="40" dir="ltr"></div>
            <div class="field"><label for="locale">{{ __('crm.fields.locale') }}</label>
                <select id="locale" name="locale">@foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)<option value="{{ $code }}" @selected(old('locale', $lead->locale) === $code)>{{ $label }}</option>@endforeach</select></div>
            @if ($lead->closed_at)
                <input type="hidden" name="stage_id" value="{{ $lead->stage_id }}">
            @else
                <div class="field"><label for="stage_id">{{ __('crm.leads.stage') }}</label>
                    <select id="stage_id" name="stage_id">@foreach ($stages as $s)<option value="{{ $s->id }}" @selected((int) old('stage_id', $lead->stage_id) === $s->id)>{{ $s->name() }}</option>@endforeach</select></div>
            @endif
            <div class="field"><label for="probability">{{ __('crm.leads.probability') }} (%)</label><input id="probability" name="probability" type="number" min="0" max="100" value="{{ old('probability', $lead->probability) }}" required></div>
            <div class="field"><label for="budget">{{ __('crm.leads.budget') }}</label><input id="budget" name="budget" inputmode="decimal" value="{{ old('budget', $lead->budget) }}" dir="ltr"></div>
            <div class="field"><label for="currency">{{ __('crm.companies.currency') }}</label>
                <select id="currency" name="currency">@foreach ($currencies as $code)<option value="{{ $code }}" @selected(old('currency', $lead->currency) === $code)>{{ $code }}</option>@endforeach</select></div>
            <div class="field"><label for="next_action_on">{{ __('crm.leads.next_action') }}</label><input id="next_action_on" name="next_action_on" type="date" value="{{ old('next_action_on', $lead->next_action_on?->format('Y-m-d')) }}"></div>
            <div class="field"><label for="owner_id">{{ __('crm.companies.owner') }}</label>
                <select id="owner_id" name="owner_id"><option value="">—</option>@foreach ($owners as $id => $n)<option value="{{ $id }}" @selected((int) old('owner_id', $lead->owner_id) === $id)>{{ $n }}</option>@endforeach</select></div>
            <div class="field span-2"><label for="need">{{ __('crm.leads.need') }}</label><textarea id="need" name="need" rows="5" maxlength="10000">{{ old('need', $lead->need) }}</textarea></div>
        </div>
        <p><button class="btn primary" type="submit">{{ __('crm.save') }}</button> <a class="btn" href="{{ $lead->exists ? route('leads.show', $lead) : route('leads.index') }}">{{ __('crm.cancel') }}</a></p>
    </form>
</x-layouts.app>
