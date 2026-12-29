@if ($doc->due_date && !$doc->isCreditNote())
    <div class="notes"><strong>{{ __('documents.payment_by', ['date' => $doc->due_date->format('d/m/Y')]) }}</strong></div>
@endif
