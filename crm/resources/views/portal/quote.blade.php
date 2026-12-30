@php($m = fn ($v) => \App\Support\Money::format($v, $quote->currency, app()->getLocale()))
<x-layouts.portal :title="$quote->reference()">
    <p><a href="{{ route('portal.quotes') }}">{{ app()->getLocale() === 'ar' ? '→' : '←' }} {{ __('crm.portal.quotes') }}</a></p>
    <h1>{{ __('documents.quote') }} <span dir="ltr">{{ $quote->reference() }}</span></h1>
    <p class="head-meta">@include('quotes.status', ['status' => $quote->status]) @if ($quote->title)<span>{{ $quote->title }}</span>@endif</p>
    <section class="panel">
        <dl class="facts">
            <dt>{{ __('crm.quotes.issue_date') }}</dt><dd>{{ $quote->issue_date->format('d/m/Y') }}</dd>
            <dt>{{ __('crm.quotes.valid_until') }}</dt><dd>{{ $quote->valid_until->format('d/m/Y') }}</dd>
            <dt>{{ __('documents.net_total') }}</dt><dd dir="ltr">{{ $m($quote->net_total) }}</dd>
            <dt><strong>{{ __('documents.total_ttc') }}</strong></dt><dd dir="ltr"><strong>{{ $m($quote->total) }}</strong></dd>
            @if ($quote->decided_at)<dt>{{ __('crm.quotes.decided') }}</dt><dd>{{ $quote->decided_at->format('d/m/Y H:i') }} · {{ $quote->decided_by }}</dd>@endif
        </dl>
        <p><a class="btn" href="{{ route('portal.quotes.pdf', $quote) }}" target="_blank" rel="noopener">{{ __('crm.portal.download_pdf') }}</a></p>
    </section>

    <section class="panel">
        <h2>{{ __('crm.quotes.lines') }}</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th scope="col">{{ __('documents.description') }}</th><th scope="col" class="num">{{ __('documents.quantity') }}</th><th scope="col" class="num">{{ __('documents.total_ht') }}</th></tr></thead>
                <tbody>
                @foreach ($quote->lines as $line)
                    @if ($line->isSection())
                        <tr class="section-row"><th scope="rowgroup" colspan="3">{{ $line->description }}</th></tr>
                    @else
                        <tr><td class="pre">{{ $line->description }}</td><td class="num">{{ rtrim(rtrim((string) $line->quantity, '0'), '.') }} {{ $line->unit ? __('documents.units.' . $line->unit) : '' }}</td><td class="num"><span dir="ltr">{{ $m($line->line_total) }}</span></td></tr>
                    @endif
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if ($quote->status === 'sent' && !($quote->valid_until->isPast() && !$quote->valid_until->isToday()))
        <section class="panel">
            <h2>{{ __('crm.portal.your_answer') }}</h2>
            <form method="post" action="{{ route('portal.quotes.decide', $quote) }}" class="stack">@csrf
                <input type="hidden" name="decision" value="accept">
                <div class="field"><label for="signer">{{ __('crm.portal.signer') }}</label><input id="signer" name="signer" value="{{ old('signer', $account->contact->fullName()) }}" required maxlength="150" autocomplete="name"></div>
                <div class="check"><input id="agree" name="agree" type="checkbox" value="1" required><label for="agree">{{ __('crm.portal.agree', ['ref' => "\u{2066}" . $quote->reference() . "\u{2069}", 'total' => "\u{2066}" . $m($quote->total) . "\u{2069}"]) }}</label></div>
                <p><button class="btn primary" type="submit">{{ __('crm.portal.accept') }}</button></p>
            </form>
            <form method="post" action="{{ route('portal.quotes.decide', $quote) }}" class="stack" data-confirm="{{ __('crm.portal.confirm_refuse') }}">@csrf
                <input type="hidden" name="decision" value="refuse">
                <div class="field"><label for="comment">{{ __('crm.portal.refuse_comment') }}</label><textarea id="comment" name="comment" rows="2" maxlength="500"></textarea></div>
                <p><button class="btn danger" type="submit">{{ __('crm.portal.refuse') }}</button></p>
            </form>
            <p class="help">{{ __('crm.portal.decision_help') }}</p>
        </section>
    @endif
</x-layouts.portal>
