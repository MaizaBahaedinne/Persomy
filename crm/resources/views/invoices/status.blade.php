@php($s = $invoice->displayStatus())
<span @class(['badge', 'ok' => in_array($s, ['paid', 'credited'], true), 'warn' => in_array($s, ['issued', 'partial'], true), 'err' => $s === 'overdue'])>{{ __('crm.invoices.statuses.' . $s) }}</span>
