<x-layouts.app :title="__('crm.nav.audit')">
    <form method="get" class="filters">
        <label for="f-user">{{ __('crm.audit.user') }}</label>
        <select id="f-user" name="user"><option value="">{{ __('crm.all') }}</option>@foreach ($users as $id => $name)<option value="{{ $id }}" @selected((string) request('user') === (string) $id)>{{ $name }}</option>@endforeach</select>
        <label for="f-action">{{ __('crm.audit.action') }}</label>
        <input id="f-action" name="action" value="{{ request('action') }}" dir="ltr" maxlength="40">
        <button class="btn" type="submit">{{ __('crm.filter') }}</button>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th scope="col">{{ __('crm.audit.date') }}</th><th scope="col">{{ __('crm.audit.user') }}</th><th scope="col">{{ __('crm.audit.action') }}</th><th scope="col">{{ __('crm.audit.subject') }}</th><th scope="col">{{ __('crm.audit.changes') }}</th><th scope="col">IP</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td>{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                    <td>{{ $log->user?->name ?? '—' }}</td>
                    <td dir="ltr"><code>{{ $log->action }}</code></td>
                    <td dir="ltr">{{ $log->auditable_type ? class_basename($log->auditable_type) . ' #' . $log->auditable_id : '—' }}</td>
                    <td dir="ltr" class="changes">
                        @foreach (($log->new_values ?? $log->old_values ?? []) as $k => $v)
                            <div><code>{{ $k }}</code> : @if (isset($log->old_values[$k]) && $log->new_values)<del>{{ is_scalar($log->old_values[$k]) ? $log->old_values[$k] : json_encode($log->old_values[$k]) }}</del> → @endif{{ is_scalar($v) || $v === null ? ($v ?? '∅') : json_encode($v) }}</div>
                        @endforeach
                    </td>
                    <td dir="ltr">{{ $log->ip }}</td>
                </tr>
            @empty
                <tr><td colspan="6">{{ __('crm.audit.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links('pagination') }}
</x-layouts.app>
