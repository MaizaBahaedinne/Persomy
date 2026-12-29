@php($st = $invoice->displayStatus())
<span @class(['badge', 'ok' => $st === 'paid', 'warn' => in_array($st, ['to_pay', 'partial'], true), 'err' => $st === 'overdue', 'info' => $st === 'draft'])>{{ __('crm.supplier_invoices.statuses.' . $st) }}</span>
