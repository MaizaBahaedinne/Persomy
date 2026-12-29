<x-layouts.app :title="__('crm.nav.exports')">
    <p class="lead">{{ __('crm.exports.intro') }}</p>
    <div class="cols">
        @foreach (\App\Http\Controllers\ExportController::available(auth()->user()) as $journal)
            <section class="panel">
                <h2>{{ __('crm.exports.journals.' . $journal) }}</h2>
                <p class="muted">{{ __('crm.exports.help.' . $journal) }}</p>
                <form method="get" action="{{ route('exports.download', $journal) }}" class="stack">
                    <div class="grid-2">
                        <div class="field"><label for="from-{{ $journal }}">{{ __('crm.exports.from') }}</label><input id="from-{{ $journal }}" name="from" type="date" value="{{ $from }}" required></div>
                        <div class="field"><label for="to-{{ $journal }}">{{ __('crm.exports.to') }}</label><input id="to-{{ $journal }}" name="to" type="date" value="{{ $to }}" required></div>
                    </div>
                    <p><button class="btn primary" type="submit"><x-icon name="download" size="16" /> {{ __('crm.exports.download') }}</button></p>
                </form>
            </section>
        @endforeach
    </div>
    <p class="help">{{ __('crm.exports.format') }}</p>
</x-layouts.app>
