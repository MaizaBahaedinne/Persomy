@if ($company['iban'] || $company['rib'])
    <table style="margin-top:10pt;"><tr><td style="background-color:#f6f4fb; padding:9pt 11pt; border-radius:8pt;">
        <div class="card-title">{{ __('documents.bank_details') }}</div>
        @if ($company['bank']){{ $company['bank'] }}<br>@endif
        @if ($company['rib'])RIB : <span dir="ltr">{{ $company['rib'] }}</span><br>@endif
        @if ($company['iban'])IBAN : <span dir="ltr">{{ $company['iban'] }}</span><br>@endif
        @if ($company['bic'])BIC : <span dir="ltr">{{ $company['bic'] }}</span>@endif
    </td></tr></table>
@endif
