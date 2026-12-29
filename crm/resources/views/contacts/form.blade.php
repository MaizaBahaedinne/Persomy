<x-layouts.app :title="$contact->exists ? $contact->fullName() : __('crm.contacts.new')">
    <p class="muted"><a href="{{ route('companies.show', $company) }}">← {{ $company->name }}</a></p>
    <form method="post" action="{{ $contact->exists ? route('contacts.update', $contact) : route('contacts.store', $company) }}" class="panel stack narrow">
        @csrf @if ($contact->exists) @method('put') @endif
        <div class="grid-2">
            <div class="field"><label for="first_name">{{ __('crm.contacts.first_name') }}</label><input id="first_name" name="first_name" value="{{ old('first_name', $contact->first_name) }}" maxlength="80"></div>
            <div class="field"><label for="last_name">{{ __('crm.contacts.last_name') }}</label><input id="last_name" name="last_name" value="{{ old('last_name', $contact->last_name) }}" required maxlength="80"></div>
            <div class="field span-2"><label for="job_title">{{ __('crm.contacts.job_title') }}</label><input id="job_title" name="job_title" value="{{ old('job_title', $contact->job_title) }}" maxlength="100"></div>
            <div class="field"><label for="email">{{ __('crm.fields.email') }}</label><input id="email" name="email" type="email" value="{{ old('email', $contact->email) }}" maxlength="150" dir="ltr"></div>
            <div class="field"><label for="phone">{{ __('crm.companies.phone') }}</label><input id="phone" name="phone" value="{{ old('phone', $contact->phone) }}" maxlength="40" dir="ltr"></div>
            <div class="field"><label for="locale">{{ __('crm.fields.locale') }}</label>
                <select id="locale" name="locale">@foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)<option value="{{ $code }}" @selected(old('locale', $contact->locale) === $code)>{{ $label }}</option>@endforeach</select></div>
            <div class="check"><input type="hidden" name="is_primary" value="0"><input id="is_primary" name="is_primary" type="checkbox" value="1" @checked(old('is_primary', $contact->is_primary))><label for="is_primary">{{ __('crm.contacts.primary') }}</label></div>
            <div class="field span-2"><label for="notes">{{ __('crm.companies.notes') }}</label><textarea id="notes" name="notes" rows="3" maxlength="5000">{{ old('notes', $contact->notes) }}</textarea></div>
        </div>
        <p><button class="btn primary" type="submit">{{ __('crm.save') }}</button> <a class="btn" href="{{ route('companies.show', $company) }}">{{ __('crm.cancel') }}</a></p>
    </form>
    @if ($contact->exists)
        <form method="post" action="{{ route('contacts.destroy', $contact) }}" class="narrow" data-confirm="{{ __('crm.confirm') }}">@csrf @method('delete')<button class="btn danger" type="submit">{{ __('crm.delete') }}</button></form>
    @endif
</x-layouts.app>
