<x-layouts.guest :title="__('crm.2fa.recovery_title')">
    <h1>{{ __('crm.2fa.recovery_title') }}</h1>
    <p class="alert warn">{{ __('crm.2fa.recovery_help') }}</p>
    <ul class="codes">@foreach ($codes as $code)<li><code>{{ $code }}</code></li>@endforeach</ul>
    <p><a class="btn primary" href="{{ route('dashboard') }}">{{ __('crm.2fa.recovery_done') }}</a></p>
</x-layouts.guest>
