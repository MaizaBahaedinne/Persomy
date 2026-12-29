{{ trans_choice('crm.recurring.mail_intro', count($invoices), ['n' => count($invoices)]) }}

@foreach ($invoices as $invoice)
- {{ $invoice->company?->name }} · {{ $invoice->title }} · {{ \App\Support\Money::format($invoice->grand_total, $invoice->currency) }}
  {{ route('invoices.show', $invoice) }}
@endforeach

{{ __('crm.recurring.mail_outro') }}
