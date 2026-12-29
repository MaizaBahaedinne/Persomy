<span class="label">{{ __('documents.supplier') }}</span><br>
<b style="font-size:11pt; color:#402371;">{{ $doc->supplier->name }}</b><br>
@if ($doc->supplier->contact_name){{ $doc->supplier->contact_name }}<br>@endif
@if ($doc->supplier->address){!! nl2br(e($doc->supplier->address)) !!}<br>@endif
@if (trim($doc->supplier->city . ' ' . $doc->supplier->country) !== ''){{ $doc->supplier->city }} {{ $doc->supplier->country }}<br>@endif
@if ($doc->supplier->email)<span dir="ltr">{{ $doc->supplier->email }}</span><br>@endif
@if ($doc->supplier->tax_id)<span class="small muted">{{ __('documents.tax_id') }} : <span dir="ltr">{{ $doc->supplier->tax_id }}</span></span>@endif
