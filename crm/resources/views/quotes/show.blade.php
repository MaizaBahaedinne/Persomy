@php($m = fn ($v) => \App\Support\Money::format($v, $quote->currency, app()->getLocale()))
<x-layouts.app :title="__('crm.quotes.quote') . ' ' . $quote->reference()">
    <div class="toolbar between">
        <p class="head-meta">
            @include('quotes.status', ['status' => $quote->status])
            <a href="{{ route('companies.show', $quote->company) }}">{{ $quote->company->name }}</a>
            @if ($quote->title)<span class="muted">· {{ $quote->title }}</span>@endif
        </p>
        <div class="actions">
            <a class="btn" href="{{ route('quotes.pdf', $quote) }}" target="_blank" rel="noopener">{{ __('crm.quotes.pdf') }}</a>
            @can('quotes.edit')
                @if ($quote->isEditable())
                    <a class="btn" href="{{ route('quotes.edit', $quote) }}">{{ __('crm.edit') }}</a>
                    <form method="post" action="{{ route('quotes.finalize', $quote) }}" data-confirm="{{ $needsApproval && !auth()->user()->can('quotes.approve') ? __('crm.quotes.confirm_submit') : __('crm.quotes.confirm_send') }}">@csrf
                        <button class="btn primary" type="submit">{{ $needsApproval && !auth()->user()->can('quotes.approve') ? __('crm.quotes.submit') : __('crm.quotes.mark_sent') }}</button></form>
                @endif
                @if (in_array($quote->status, ['sent', 'refused', 'expired'], true))
                    <form method="post" action="{{ route('quotes.version', $quote) }}" data-confirm="{{ __('crm.quotes.confirm_version') }}">@csrf<button class="btn" type="submit">{{ __('crm.quotes.new_version') }}</button></form>
                @endif
                <form method="post" action="{{ route('quotes.duplicate', $quote) }}">@csrf<button class="btn" type="submit">{{ __('crm.quotes.duplicate') }}</button></form>
                @if ($quote->status === 'draft' && $quote->number === null)
                    <form method="post" action="{{ route('quotes.destroy', $quote) }}" data-confirm="{{ __('crm.confirm') }}">@csrf @method('delete')<button class="btn danger" type="submit">{{ __('crm.delete') }}</button></form>
                @endif
            @endcan
        </div>
    </div>

    @if ($quote->status === 'draft' && $needsApproval)
        <div class="alert warn" role="status">{{ __('crm.quotes.needs_approval') }}</div>
    @endif
    @if ($quote->status === 'draft' && $quote->approval_comment)
        <div class="alert err" role="status"><strong>{{ __('crm.quotes.rejected_reason') }}</strong> {{ $quote->approval_comment }}</div>
    @endif

    @if ($quote->status === 'pending')
        @can('quotes.approve')
            <section class="panel">
                <h2>{{ __('crm.quotes.approval') }}</h2>
                <p>{{ __('crm.quotes.approval_help') }}</p>
                <div class="cols">
                    <form method="post" action="{{ route('quotes.approve', $quote) }}" class="stack">@csrf
                        <div class="field"><label for="approve_comment">{{ __('crm.quotes.comment_optional') }}</label><textarea id="approve_comment" name="comment" rows="2" maxlength="500"></textarea></div>
                        <p><button class="btn primary" type="submit">{{ __('crm.quotes.approve') }}</button></p>
                    </form>
                    <form method="post" action="{{ route('quotes.reject', $quote) }}" class="stack">@csrf
                        <div class="field"><label for="reject_comment">{{ __('crm.quotes.reject_reason') }}</label><textarea id="reject_comment" name="comment" rows="2" maxlength="500" required></textarea></div>
                        <p><button class="btn danger" type="submit">{{ __('crm.quotes.reject') }}</button></p>
                    </form>
                </div>
            </section>
        @else
            <div class="alert warn" role="status">{{ __('crm.quotes.waiting_approval') }}</div>
        @endcan
    @endif

    @if ($quote->status === 'sent')
        @can('quotes.edit')
            <section class="panel">
                <h2>{{ __('crm.quotes.record_decision') }}</h2>
                <p class="help">{{ __('crm.quotes.record_decision_help') }}</p>
                <form method="post" action="{{ route('quotes.decide', $quote) }}" class="stack">@csrf
                    <div class="field"><label for="decision_comment">{{ __('crm.quotes.comment_optional') }}</label><textarea id="decision_comment" name="comment" rows="2" maxlength="500"></textarea></div>
                    <p class="actions"><button class="btn primary" type="submit" name="decision" value="accept">{{ __('crm.quotes.mark_accepted') }}</button>
                        <button class="btn danger" type="submit" name="decision" value="refuse">{{ __('crm.quotes.mark_refused') }}</button></p>
                </form>
            </section>
        @endcan
    @endif

    @if ($quote->status === 'accepted' && (auth()->user()->can('invoices.edit') || $invoices->isNotEmpty()))
        <section class="panel">
            <h2>{{ __('crm.invoices.billing') }}</h2>
            @if ($invoices->isNotEmpty())
                <ul>@foreach ($invoices as $inv)<li><a href="{{ route('invoices.show', $inv) }}"><span dir="ltr">{{ $inv->reference() }}</span></a> · {{ __('crm.invoices.types.' . $inv->type) }} · <span dir="ltr">{{ \App\Support\Money::format($inv->grand_total, $inv->currency, app()->getLocale()) }}</span> @include('invoices.status', ['invoice' => $inv])</li>@endforeach</ul>
            @endif
            @can('invoices.edit')
                <div class="cols">
                    <form method="post" action="{{ route('quotes.invoice', $quote) }}" class="stack">@csrf
                        <input type="hidden" name="kind" value="invoice">
                        <p class="help">{{ __('crm.invoices.final_help') }}</p>
                        <p><button class="btn primary" type="submit">{{ __('crm.invoices.make_final') }}</button></p>
                    </form>
                    <form method="post" action="{{ route('quotes.invoice', $quote) }}" class="stack">@csrf
                        <input type="hidden" name="kind" value="deposit">
                        <div class="field"><label for="percent">{{ __('crm.invoices.deposit_percent_label') }}</label><input id="percent" name="percent" inputmode="decimal" dir="ltr" required value="{{ old('percent') }}"></div>
                        <p><button class="btn" type="submit">{{ __('crm.invoices.make_deposit') }}</button></p>
                    </form>
                </div>
            @endcan
        </section>
    @endif

    @if ($quote->status === 'accepted' && ($project || auth()->user()->can('projects.edit')))
        <section class="panel">
            <h2>{{ __('crm.nav.projects') }}</h2>
            @if ($project)
                <p><a href="{{ route('projects.show', $project) }}"><span dir="ltr">{{ $project->code }}</span> · {{ $project->name }}</a> <span class="badge">{{ __('crm.projects.statuses.' . $project->status) }}</span></p>
            @else
                <form method="post" action="{{ route('quotes.project', $quote) }}" class="stack">@csrf
                    <p class="help">{{ __('crm.projects.from_quote_help') }}</p>
                    <p><button class="btn primary" type="submit">{{ __('crm.projects.from_quote') }}</button></p>
                </form>
            @endif
        </section>
    @endif

    <div class="cols">
        <section class="panel">
            <h2>{{ __('crm.quotes.summary') }}</h2>
            <dl class="facts">
                <dt>{{ __('crm.quotes.reference') }}</dt><dd dir="ltr">{{ $quote->reference() }}</dd>
                <dt>{{ __('crm.quotes.contact') }}</dt><dd>{{ $quote->contact?->fullName() ?? '—' }}</dd>
                <dt>{{ __('crm.quotes.issue_date') }}</dt><dd>{{ $quote->issue_date->format('d/m/Y') }}</dd>
                <dt>{{ __('crm.quotes.valid_until') }}</dt><dd>{{ $quote->valid_until->format('d/m/Y') }}</dd>
                <dt>{{ __('crm.quotes.locale') }}</dt><dd>{{ \App\Http\Middleware\SetLocale::LOCALES[$quote->locale] ?? $quote->locale }} · {{ $quote->currency }}</dd>
                @if ($quote->lead)<dt>{{ __('crm.quotes.lead') }}</dt><dd><a href="{{ route('leads.show', $quote->lead) }}">{{ $quote->lead->title }}</a></dd>@endif
                <dt>{{ __('crm.quotes.created_by') }}</dt><dd>{{ $quote->creator?->name ?? '—' }}</dd>
                @if ($quote->approved_at)<dt>{{ __('crm.quotes.approved_by') }}</dt><dd>{{ $quote->approver?->name }} · {{ $quote->approved_at->format('d/m/Y H:i') }}@if ($quote->approval_comment)<br><span class="muted">{{ $quote->approval_comment }}</span>@endif</dd>@endif
                @if ($quote->sent_at)<dt>{{ __('crm.quotes.sent_at') }}</dt><dd>{{ $quote->sent_at->format('d/m/Y H:i') }}</dd>@endif
                @if ($quote->decided_at)<dt>{{ __('crm.quotes.decided') }}</dt><dd>{{ $quote->decided_at->format('d/m/Y H:i') }} · {{ $quote->decided_by }}@if ($quote->decided_ip) <span class="muted" dir="ltr">({{ $quote->decided_ip }})</span>@endif @if ($quote->decision_comment)<br><span class="muted">{{ $quote->decision_comment }}</span>@endif</dd>@endif
            </dl>
            @if ($versions->count() > 1)
                <h3>{{ __('crm.quotes.versions') }}</h3>
                <p>@foreach ($versions as $v)<a href="{{ route('quotes.show', $v->id) }}" @if ($v->id === $quote->id) aria-current="page" @endif>v{{ $v->version }}</a> <span class="muted">({{ __('crm.quotes.statuses.' . $v->status) }})</span>@if (!$loop->last) · @endif @endforeach</p>
            @endif
        </section>
        <section class="panel">
            <h2>{{ __('crm.quotes.totals') }}</h2>
            <dl class="facts totals">
                <dt>{{ __('documents.subtotal') }}</dt><dd dir="ltr">{{ $m($quote->subtotal) }}</dd>
                @if ((float) $quote->discount_total > 0)
                    <dt>{{ __('documents.global_discount') }} (<span dir="ltr">{{ rtrim(rtrim((string) $quote->discount_percent, '0'), '.') }}&nbsp;%</span>)</dt><dd dir="ltr">− {{ $m($quote->discount_total) }}</dd>
                    <dt>{{ __('documents.net_total') }}</dt><dd dir="ltr">{{ $m($quote->net_total) }}</dd>
                @endif
                @foreach ($quote->tax_breakdown ?? [] as $row)
                    <dt>{{ __('documents.vat') }} <span dir="ltr">{{ rtrim(rtrim($row['rate'], '0'), '.') }}&nbsp;%</span></dt><dd dir="ltr">{{ $m($row['tax']) }}</dd>
                @endforeach
                <dt><strong>{{ __('documents.total_ttc') }}</strong></dt><dd dir="ltr"><strong>{{ $m($quote->total) }}</strong></dd>
                @if ($showMargin)
                    @php($margin = $quote->margin())
                    <dt>{{ __('crm.quotes.margin') }}</dt><dd dir="ltr">{{ $margin === null ? __('crm.quotes.margin_unknown') : $m($margin) }}</dd>
                @endif
            </dl>
        </section>
    </div>

    <section class="panel">
        <h2>{{ __('crm.quotes.lines') }}</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th scope="col">{{ __('documents.description') }}</th><th scope="col" class="num">{{ __('documents.quantity') }}</th><th scope="col" class="num">{{ __('documents.unit_price') }}</th><th scope="col" class="num">{{ __('documents.discount') }}</th><th scope="col" class="num">{{ __('documents.vat') }}</th><th scope="col" class="num">{{ __('documents.total_ht') }}</th></tr></thead>
                <tbody>
                @foreach ($quote->lines as $line)
                    @if ($line->isSection())
                        <tr class="section-row"><th scope="rowgroup" colspan="6">{{ $line->description }}</th></tr>
                    @else
                        <tr>
                            <td class="pre">{{ $line->description }}</td>
                            <td class="num">{{ rtrim(rtrim((string) $line->quantity, '0'), '.') }} {{ $line->unit ? __('documents.units.' . $line->unit) : '' }}</td>
                            <td class="num"><span dir="ltr">{{ $m($line->unit_price) }}</span></td>
                            <td class="num">@if ((float) $line->discount_percent > 0)<span dir="ltr">{{ rtrim(rtrim((string) $line->discount_percent, '0'), '.') }}&nbsp;%</span>@endif</td>
                            <td class="num"><span dir="ltr">{{ rtrim(rtrim((string) $line->tax_rate, '0'), '.') }}&nbsp;%</span></td>
                            <td class="num"><span dir="ltr">{{ $m($line->line_total) }}</span></td>
                        </tr>
                    @endif
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($quote->notes)<p class="notes">{{ $quote->notes }}</p>@endif
        @if ($quote->internal_notes)<p class="notes muted"><strong>{{ __('crm.quotes.internal_notes') }} :</strong> {{ $quote->internal_notes }}</p>@endif
    </section>
</x-layouts.app>
