<x-layouts.portal :title="__('crm.portal.account.title')">
    <h1>{{ __('crm.portal.account.title') }}</h1>
    <section class="panel">
        <h2>{{ __('crm.portal.your_details') }}</h2>
        <dl class="facts">
            <dt>{{ __('crm.fields.name') }}</dt><dd>{{ $contact->fullName() }}</dd>
            @if ($contact->job_title)<dt>{{ __('crm.portal.account.job_title') }}</dt><dd>{{ $contact->job_title }}</dd>@endif
            @if ($company)<dt>{{ __('crm.portal.account.company') }}</dt><dd>{{ $company->name }}</dd>@endif
            <dt>{{ __('crm.fields.email') }}</dt><dd dir="ltr">{{ $account->email }}</dd>
            @if ($contact->phone)<dt>{{ __('crm.companies.phone') }}</dt><dd dir="ltr">{{ $contact->phone }}</dd>@endif
        </dl>
        <p class="help">{{ __('crm.portal.account.details_help') }} <a href="{{ route('portal.requests.create', ['category' => 'other']) }}">{{ __('crm.portal.new_request') }}</a></p>
    </section>
    <form method="post" action="{{ route('portal.account.locale') }}" class="panel">
        @csrf @method('put')
        <h2>{{ __('crm.portal.account.language') }}</h2>
        <div class="toolbar">
            <label for="locale" class="sr-only">{{ __('crm.portal.account.language') }}</label>
            <select id="locale" name="locale">@foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $label)<option value="{{ $code }}" lang="{{ $code }}" @selected($contact->locale === $code)>{{ $label }}</option>@endforeach</select>
            <button class="btn" type="submit">{{ __('crm.save') }}</button>
        </div>
        <p class="help">{{ __('crm.portal.account.language_help') }}</p>
    </form>
    <form method="post" action="{{ route('portal.account.password') }}" class="panel" id="security">
        @csrf @method('put')
        <h2>{{ __('crm.portal.account.security') }}</h2>
        <div class="grid-2">
            <div class="field span-2"><label for="current_password">{{ __('crm.portal.account.current_password') }}</label><input id="current_password" name="current_password" type="password" autocomplete="current-password" required></div>
            <div class="field"><label for="password">{{ __('crm.portal.account.new_password') }}</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required></div>
            <div class="field"><label for="password_confirmation">{{ __('crm.portal.account.confirm_password') }}</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required></div>
        </div>
        <p class="help">{{ __('crm.portal.account.password_help') }}</p>
        <p><button class="btn primary" type="submit">{{ __('crm.portal.account.change_password') }}</button></p>
    </form>
</x-layouts.portal>
