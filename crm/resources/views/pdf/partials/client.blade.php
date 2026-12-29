<span class="label">{{ __('documents.client') }}</span><br>
<b style="font-size:11pt; color:#402371;">{{ $doc->company->name }}</b><br>
@if ($doc->contact){{ $doc->contact->fullName() }}<br>@endif
@if ($doc->company->address){!! nl2br(e($doc->company->address)) !!}<br>@endif
@if (trim($doc->company->postal_code . ' ' . $doc->company->city . ' ' . $doc->company->country) !== ''){{ trim($doc->company->postal_code . ' ' . $doc->company->city) }} {{ $doc->company->country }}<br>@endif
@if ($doc->company->tax_id)<span class="small muted">{{ __('documents.tax_id') }} : <span dir="ltr">{{ $doc->company->tax_id }}</span></span>@endif
