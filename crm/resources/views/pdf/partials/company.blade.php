<span class="label">{{ __('documents.issuer') }}</span><br>
<b style="font-size:11pt; color:#402371;">{{ $company['name'] ?? '' }}</b><br>
@if ($company['address']){!! nl2br(e($company['address'])) !!}<br>@endif
@if ($company['city']){{ $company['city'] }}<br>@endif
@if ($company['phone'])<span dir="ltr">{{ $company['phone'] }}</span><br>@endif
@if ($company['email'])<span dir="ltr">{{ $company['email'] }}</span><br>@endif
@if ($company['tax_id'])<span class="small muted">{{ __('documents.tax_id') }} : <span dir="ltr">{{ $company['tax_id'] }}</span></span>@endif
