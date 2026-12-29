@php
    $level = min($reminder->level, 3);
    $amount = \App\Support\Money::format($invoice->balance(), $invoice->currency, $invoice->locale);
@endphp
{{ __('documents.reminder.greeting') }}

{{ __('documents.reminder.bodies.' . $level, ['number' => "\u{2066}" . $invoice->number . "\u{2069}", 'date' => $invoice->issue_date->format('d/m/Y'), 'due' => $invoice->due_date->format('d/m/Y'), 'amount' => "\u{2066}" . $amount . "\u{2069}"]) }}

{{ __('documents.reminder.already_paid') }}

{{ __('documents.reminder.attachments') }}

{{ __('documents.reminder.closing') }}

{{ \App\Models\Setting::get('company.name', config('app.name')) }}
