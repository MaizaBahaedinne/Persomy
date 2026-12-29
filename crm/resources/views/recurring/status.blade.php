@if ($model->is_active)
    <span class="badge ok">{{ __('crm.recurring.states.active') }}</span>
@elseif ($model->isFinished())
    <span class="badge">{{ __('crm.recurring.states.finished') }}</span>
@else
    <span class="badge warn">{{ __('crm.recurring.states.paused') }}</span>
@endif
