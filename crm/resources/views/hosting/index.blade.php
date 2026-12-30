<x-layouts.app :title="__('crm.nav.hosting')">
    <div class="toolbar between">
        <p class="muted">
            {{ __('crm.hosting.intro') }}
            @if ($lastSync) {{ __('crm.hosting.last_sync', ['date' => \Illuminate\Support\Carbon::parse($lastSync)->format('d/m/Y H:i')]) }}@endif
        </p>
        <form method="post" action="{{ route('hosting.sync') }}">@csrf<button class="btn" type="submit">{{ __('crm.hosting.sync') }}</button></form>
    </div>
    @if (!$fileOk)<p class="alert warn">{{ __('crm.hosting.file_missing') }}</p>@endif
    @error('hosting')<p class="alert err">{{ $message }}</p>@enderror

    <div class="table-wrap">
        <table>
            <thead><tr>
                <th scope="col">{{ __('crm.hosting.domain') }}</th>
                <th scope="col">{{ __('crm.hosting.client') }}</th>
                <th scope="col">{{ __('crm.hosting.package') }}</th>
                <th scope="col">{{ __('crm.hosting.ssl') }}</th>
                <th scope="col">{{ __('crm.hosting.billing') }}</th>
                <th scope="col"><span class="sr-only">{{ __('crm.actions') }}</span></th>
            </tr></thead>
            @forelse ($groups as $g)
            <tbody class="tree-group">
            @foreach ([$g['site'], ...$g['children']] as $s)
                @php($leaf = $s !== $g['site'])
                    @php($ssl = $s->sslState())
                    @php($issue = $s->billingIssue())
                    <tr @class(['muted' => $s->missing_since, 'tree-root' => $leaf === false && $g['children'], 'tree-leaf' => $leaf])>
                        <td>
                            @if ($leaf)<span class="sub-item" aria-hidden="true">↳</span>@endif<a dir="ltr" href="https://{{ $s->domain }}" target="_blank" rel="noopener noreferrer">{{ $s->domain }}</a>
                            @if ($s->missing_since)<span class="badge">{{ __('crm.hosting.missing') }}</span>@elseif ($s->state && $s->state !== 'Active')<span class="badge warn">{{ $s->state }}</span>@endif
                        </td>
                        <td>@if ($s->company)<a href="{{ route('companies.show', $s->company) }}">{{ $s->company->name }}</a>@else<span class="muted">—</span>@endif</td>
                        <td><span dir="ltr">{{ $s->package ?? '—' }}@if ($s->panel_user) <span class="muted small">· {{ $s->panel_user }}</span>@endif</span></td>
                        <td>
                            @if ($ssl === 'unknown')
                                <span class="badge">{{ __('crm.hosting.ssl_states.unknown') }}</span>
                            @else
                                <span @class(['badge', 'ok' => $ssl === 'ok', 'warn' => $ssl === 'warn', 'err' => $ssl === 'expired'])>{{ __('crm.hosting.ssl_states.' . $ssl, ['date' => $s->ssl_expires_at->format('d/m/Y')]) }}</span>
                            @endif
                            @if ($s->ssl_error)<span class="muted small d-block">{{ \Illuminate\Support\Facades\Lang::has('crm.hosting.ssl_errors.' . $s->ssl_error) ? __('crm.hosting.ssl_errors.' . $s->ssl_error) : $s->ssl_error }}</span>@endif
                        </td>
                        <td>
                            @if ($issue)
                                <span class="badge {{ $issue === 'not_billed' ? 'err' : 'warn' }}">{{ __('crm.hosting.issues.' . $issue) }}</span>
                            @else
                                <span @class(['badge', 'ok' => $s->billing === 'billed'])>{{ __('crm.hosting.modes.' . $s->billing) }}</span>
                                @if ($s->recurringInvoice)<a class="small" href="{{ route('recurring.show', $s->recurringInvoice) }}">{{ $s->recurringInvoice->frequencyLabel() }}</a>@endif
                            @endif
                        </td>
                        <td><a class="btn small" href="{{ route('hosting.edit', $s) }}">{{ __('crm.edit') }}</a></td>
                    </tr>
            @endforeach
            </tbody>
            @empty
            <tbody><tr><td colspan="6" class="muted">{{ __('crm.hosting.empty') }}</td></tr></tbody>
            @endforelse
        </table>
    </div>

    @if ($orphans->isNotEmpty())
        <section class="panel">
            <h2>{{ __('crm.hosting.orphans') }}</h2>
            <p class="help">{{ __('crm.hosting.orphans_help') }}</p>
            <ul>
                @foreach ($orphans as $r)
                    <li><a href="{{ route('recurring.show', $r) }}">{{ $r->company?->name }} — {{ $r->title ?: '#' . $r->id }}</a> <span class="muted small">({{ $r->frequencyLabel() }})</span></li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.app>
