            @if ($company['logo'])<img src="{{ $company['logo'] }}" style="max-height:48pt; max-width:160pt;"><br>@endif
            <strong>{{ $company['name'] ?? '' }}</strong><br>
            <span class="muted">
                @if ($company['address']){!! nl2br(e($company['address'])) !!}<br>@endif
                @if ($company['city']){{ $company['city'] }}<br>@endif
                @if ($company['phone'])<span dir="ltr">{{ $company['phone'] }}</span><br>@endif
                @if ($company['email']){{ $company['email'] }}@endif
            </span>
