            @if ($company['iban'] || $company['rib'])
                <strong>{{ __('documents.bank_details') }}</strong><br>
                @if ($company['bank']){{ $company['bank'] }}<br>@endif
                @if ($company['rib'])RIB : <span dir="ltr">{{ $company['rib'] }}</span><br>@endif
                @if ($company['iban'])IBAN : <span dir="ltr">{{ $company['iban'] }}</span><br>@endif
                @if ($company['bic'])BIC : <span dir="ltr">{{ $company['bic'] }}</span>@endif
            @endif
