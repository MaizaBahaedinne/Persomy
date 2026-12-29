            <span class="muted small">{{ __('documents.client') }}</span><br>
            <strong>{{ $doc->company->name }}</strong><br>
            @if ($doc->contact){{ $doc->contact->fullName() }}<br>@endif
            @if ($doc->company->address){!! nl2br(e($doc->company->address)) !!}<br>@endif
            {{ trim($doc->company->postal_code . ' ' . $doc->company->city) }} {{ $doc->company->country }}<br>
            @if ($doc->company->tax_id)<span class="small">{{ __('documents.tax_id') }} : <span dir="ltr">{{ $doc->company->tax_id }}</span></span>@endif
