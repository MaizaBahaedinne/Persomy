@php($pct = $project->progress())
<div class="progress-line">
    <progress max="100" value="{{ $pct }}" aria-label="{{ __('crm.projects.progress') }}">{{ $pct }} %</progress>
    <span class="progress-pct" dir="ltr">{{ $pct }} %</span>
</div>
