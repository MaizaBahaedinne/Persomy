@php($m = fn ($v) => \App\Support\Money::format($v, $model->currency, app()->getLocale()))
<x-layouts.app :title="__('crm.recurring.title_one', ['client' => $model->company->name])">
    <div class="toolbar between">
        <p class="head-meta">
            @include('recurring.status')
            <a href="{{ route('companies.show', $model->company) }}">{{ $model->company->name }}</a>
            @if ($model->title)<span class="muted">· {{ strtr($model->title, $preview) }}</span>@endif
        </p>
        <div class="actions">
            <a class="btn" href="{{ route('recurring.edit', $model) }}">{{ __('crm.edit') }}</a>
            @if ($model->is_active)
                <form method="post" action="{{ route('recurring.generate', $model) }}" data-confirm="{{ __('crm.recurring.confirm_generate') }}">@csrf<button class="btn" type="submit">{{ __('crm.recurring.generate_now') }}</button></form>
            @endif
            @unless (!$model->is_active && $model->isFinished())
                <form method="post" action="{{ route('recurring.toggle', $model) }}">@csrf<button class="btn" type="submit">{{ $model->is_active ? __('crm.recurring.pause') : __('crm.recurring.resume') }}</button></form>
            @endunless
            <form method="post" action="{{ route('recurring.destroy', $model) }}" data-confirm="{{ __('crm.recurring.confirm_delete') }}">@csrf @method('delete')<button class="btn danger" type="submit">{{ __('crm.delete') }}</button></form>
        </div>
    </div>

    <div class="cols">
        <section class="panel">
            <h2>{{ __('crm.recurring.schedule') }}</h2>
            <dl class="facts">
                <dt>{{ __('crm.recurring.frequency') }}</dt><dd>{{ $model->frequencyLabel() }}</dd>
                <dt>{{ __('crm.recurring.start_date') }}</dt><dd>{{ $model->start_date->format('d/m/Y') }}</dd>
                <dt>{{ __('crm.recurring.next_date') }}</dt><dd>{{ $model->is_active ? $model->next_date->format('d/m/Y') : '—' }}</dd>
                @if ($model->is_active)<dt>{{ __('crm.recurring.next_period') }}</dt><dd>{{ $preview['{period}'] }}</dd>@endif
                <dt>{{ __('crm.recurring.end') }}</dt><dd>
                    @if ($model->end_date){{ __('crm.recurring.until', ['date' => $model->end_date->format('d/m/Y')]) }}@endif
                    @if ($model->max_occurrences){{ trans_choice('crm.recurring.max_times', $model->max_occurrences, ['n' => $model->max_occurrences]) }}@endif
                    @if (!$model->end_date && !$model->max_occurrences){{ __('crm.recurring.no_end') }}@endif
                </dd>
                <dt>{{ __('crm.recurring.occurrences') }}</dt><dd>{{ $model->occurrences }}</dd>
                <dt>{{ __('crm.quotes.contact') }}</dt><dd>{{ $model->contact?->fullName() ?? '—' }}</dd>
                <dt>{{ __('crm.quotes.locale') }}</dt><dd>{{ \App\Http\Middleware\SetLocale::LOCALES[$model->locale] ?? $model->locale }}</dd>
            </dl>
            <p class="help">{{ __('crm.recurring.draft_only') }}</p>
        </section>
        <section class="panel">
            <h2>{{ __('crm.quotes.lines') }}</h2>
            @if ($model->is_active)<p class="help">{{ __('crm.recurring.preview_help') }}</p>@endif
            <ul class="plain-list">
                @foreach ($model->lines as $line)
                    @if (($line['kind'] ?? 'item') === 'section')
                        <li><strong>{{ $line['description'] }}</strong></li>
                    @else
                        <li>{{ \Illuminate\Support\Str::limit(strtok(strtr($line['description'], $preview), "\n"), 80) }} · <span dir="ltr">{{ rtrim(rtrim((string) $line['quantity'], '0'), '.') }} × {{ $m($line['unit_price']) }}</span></li>
                    @endif
                @endforeach
            </ul>
            @if ($estimate !== null)<p class="estimate"><span class="muted">{{ __('crm.recurring.amount') }}</span> <strong dir="ltr">{{ $m($estimate) }}</strong></p>@endif
        </section>
    </div>

    <section class="panel">
        <h2>{{ __('crm.recurring.generated_invoices') }}</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th scope="col">{{ __('crm.quotes.reference') }}</th><th scope="col">{{ __('crm.quotes.subject') }}</th><th scope="col">{{ __('crm.quotes.issue_date') }}</th><th scope="col">{{ __('crm.quotes.status') }}</th><th scope="col" class="num">{{ __('crm.invoices.amount') }}</th></tr></thead>
                <tbody>
                @forelse ($model->invoices as $invoice)
                    <tr>
                        <td><a href="{{ route('invoices.show', $invoice) }}" dir="ltr">{{ $invoice->reference() }}</a></td>
                        <td>{{ $invoice->title }}</td>
                        <td>{{ $invoice->issue_date->format('d/m/Y') }}</td>
                        <td>@include('invoices.status')</td>
                        <td class="num"><span dir="ltr">{{ $m($invoice->grand_total) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">{{ __('crm.recurring.none_generated') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.app>
