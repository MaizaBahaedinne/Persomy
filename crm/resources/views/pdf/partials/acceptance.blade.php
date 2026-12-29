<div class="sign">
    <div class="card-title">{{ __('documents.acceptance') }}</div>
    @if ($doc->status === 'accepted')
        <span class="stamp-ok">✓ {{ __('documents.accepted_on', ['date' => $doc->decided_at->format('d/m/Y'), 'name' => $doc->decided_by]) }}</span>
    @endif
</div>
