<x-layouts.app :title="__('site.messages.title', ['name' => $message->name])">
    <p><a href="{{ route('site.messages.index') }}">{{ app()->getLocale() === 'ar' ? '→' : '←' }} {{ __('crm.nav.site_messages') }}</a></p>
    <div class="grid-2">
        <section class="panel">
            <h2>{{ $message->subject ?: __('site.messages.no_subject') }}</h2>
            <div class="message-body" lang="{{ $message->locale }}" @if ($message->locale === 'ar') dir="rtl" @endif>{!! nl2br(e($message->message)) !!}</div>
        </section>
        <section class="panel stack">
            <dl class="facts">
                <dt>{{ __('site.messages.from') }}</dt><dd>{{ $message->name }}</dd>
                <dt>{{ __('site.messages.email') }}</dt><dd dir="ltr"><a href="mailto:{{ $message->email }}">{{ $message->email }}</a></dd>
                @if ($message->company)<dt>{{ __('site.messages.company') }}</dt><dd>{{ $message->company }}</dd>@endif
                <dt>{{ __('site.messages.received') }}</dt><dd dir="ltr">{{ $message->created_at?->format('d/m/Y H:i') }}</dd>
                <dt>{{ __('site.messages.language') }}</dt><dd>{{ __('site.locale_names.' . $message->locale) }}</dd>
                <dt>{{ __('site.messages.consent') }}</dt><dd>{{ $message->consent ? __('crm.yes') : __('crm.no') }}</dd>
                <dt>{{ __('site.messages.lead') }}</dt><dd>@if ($lead)<a href="{{ route('leads.show', $lead) }}">{{ __('site.messages.lead_open') }}</a>@else{{ __('site.messages.no_lead') }}@endif</dd>
            </dl>
            <form method="post" action="{{ route('site.messages.status', $message->id) }}" class="inline-form">
                @csrf
                <label for="status">{{ __('site.status') }}</label>
                <select id="status" name="status">@foreach (\App\Http\Controllers\Site\MessageController::STATUSES as $s)<option value="{{ $s }}" @selected($message->status === $s)>{{ __('site.messages.statuses.' . $s) }}</option>@endforeach</select>
                <button class="btn" type="submit">{{ __('crm.save') }}</button>
            </form>
            <form method="post" action="{{ route('site.messages.destroy', $message->id) }}" data-confirm="{{ __('site.confirm_delete') }}">@csrf @method('delete')<button class="btn danger" type="submit">{{ __('crm.delete') }}</button></form>
        </section>
    </div>
</x-layouts.app>
