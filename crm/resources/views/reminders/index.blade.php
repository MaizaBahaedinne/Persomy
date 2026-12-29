@php($m = fn ($inv, $v) => \App\Support\Money::format($v, $inv->currency, app()->getLocale()))
<x-layouts.app :title="__('crm.nav.reminders')">
    <p class="lead">
        @if ($days)
            {{ __('crm.reminders.intro', ['days' => implode(', ', $days)]) }}
        @else
            {{ __('crm.reminders.disabled') }}
        @endif
        @can('settings.manage') <a href="{{ route('admin.settings.edit') }}#group-reminders">{{ __('crm.reminders.settings_link') }}</a>@endcan
    </p>
    @unless ($mailReady)<div class="alert warn" role="status">{{ __('crm.reminders.mail_not_ready') }}</div>@endunless

    <div class="toolbar between">
        <h2 class="h-section">{{ __('crm.reminders.to_send') }}</h2>
        <form method="post" action="{{ route('reminders.plan') }}">@csrf<button class="btn" type="submit">{{ __('crm.reminders.plan_now') }}</button></form>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr>
                <th scope="col">{{ __('crm.reminders.level') }}</th><th scope="col">{{ __('crm.quotes.reference') }}</th><th scope="col">{{ __('crm.quotes.client') }}</th>
                <th scope="col">{{ __('crm.invoices.due_date') }}</th><th scope="col">{{ __('crm.reminders.days_late') }}</th>
                <th scope="col" class="num">{{ __('crm.invoices.balance') }}</th><th scope="col">{{ __('crm.reminders.recipient') }}</th><th scope="col">{{ __('crm.actions') }}</th>
            </tr></thead>
            <tbody>
            @forelse ($pending as $reminder)
                @php($inv = $reminder->invoice)
                @php($email = $reminder->recipientEmail())
                <tr>
                    <td><span @class(['badge', 'warn' => $reminder->level < 3, 'err' => $reminder->level >= 3])>{{ __('documents.reminder.titles.' . min($reminder->level, 3)) }}</span></td>
                    <td><a href="{{ route('invoices.show', $inv) }}" dir="ltr">{{ $inv->number }}</a></td>
                    <td>{{ $inv->company?->name }}</td>
                    <td>{{ $inv->due_date->format('d/m/Y') }}</td>
                    <td>{{ (int) $inv->due_date->diffInDays(today()) }}</td>
                    <td class="num"><span dir="ltr">{{ $m($inv, $inv->balance()) }}</span></td>
                    <td>@if ($email)<span dir="ltr">{{ $email }}</span>@else<span class="muted">{{ __('crm.reminders.no_email_short') }}</span>@endif</td>
                    <td class="actions">
                        <a class="btn small" href="{{ route('reminders.pdf', $reminder) }}" target="_blank" rel="noopener">{{ __('crm.reminders.letter') }}</a>
                        @if ($mailReady && $email)
                            <form method="post" action="{{ route('reminders.send', $reminder) }}" data-confirm="{{ __('crm.reminders.confirm_send', ['email' => $email]) }}">@csrf<button class="btn small primary" type="submit">{{ __('crm.reminders.send') }}</button></form>
                        @endif
                        <form method="post" action="{{ route('reminders.done', $reminder) }}">@csrf<button class="btn small" type="submit">{{ __('crm.reminders.done') }}</button></form>
                        <form method="post" action="{{ route('reminders.skip', $reminder) }}">@csrf<button class="btn small" type="submit">{{ __('crm.reminders.skip') }}</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted">{{ __('crm.reminders.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <h2 class="h-section">{{ __('crm.reminders.history') }}</h2>
    <div class="table-wrap">
        <table>
            <thead><tr>
                <th scope="col">{{ __('crm.reminders.level') }}</th><th scope="col">{{ __('crm.quotes.reference') }}</th><th scope="col">{{ __('crm.quotes.client') }}</th>
                <th scope="col">{{ __('crm.quotes.status') }}</th><th scope="col">{{ __('crm.reminders.when') }}</th><th scope="col">{{ __('crm.reminders.by') }}</th>
            </tr></thead>
            <tbody>
            @forelse ($history as $reminder)
                <tr>
                    <td>{{ __('documents.reminder.titles.' . min($reminder->level, 3)) }}</td>
                    <td><a href="{{ route('invoices.show', $reminder->invoice) }}" dir="ltr">{{ $reminder->invoice->number }}</a></td>
                    <td>{{ $reminder->invoice->company?->name }}</td>
                    <td>{{ __('crm.reminders.statuses.' . ($reminder->status === 'sent' ? $reminder->channel : 'skipped')) }}@if ($reminder->recipient) · <span dir="ltr">{{ $reminder->recipient }}</span>@endif</td>
                    <td>{{ ($reminder->sent_at ?? $reminder->updated_at)->format('d/m/Y H:i') }}</td>
                    <td>{{ $reminder->sender?->name ?? __('crm.reminders.automatic') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">{{ __('crm.reminders.no_history') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>
