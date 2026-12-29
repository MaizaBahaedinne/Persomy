<x-layouts.app :title="__('crm.nav.currencies')">
    <form method="post" action="{{ route('admin.currencies.update') }}" class="panel stack narrow">
        @csrf @method('put')
        <p class="muted">{{ __('crm.currencies.help', ['base' => $base]) }}</p>
        @foreach ($currencies as $c)
            <div class="check">
                <input id="cur-{{ $c->code }}" name="active[]" type="checkbox" value="{{ $c->code }}" @checked($c->is_active) @disabled($c->code === $base)>
                <label for="cur-{{ $c->code }}"><strong dir="ltr">{{ $c->code }}</strong> — {{ $c->name }} ({{ $c->symbol }}, {{ trans_choice('crm.currencies.decimals', $c->decimals, ['n' => $c->decimals]) }})</label>
            </div>
        @endforeach
        <p><button class="btn primary" type="submit">{{ __('crm.save') }}</button></p>
    </form>
</x-layouts.app>
