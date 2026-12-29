<x-layouts.app :title="__('crm.nav.users')">
    <p class="toolbar"><a class="btn primary" href="{{ route('admin.users.create') }}">{{ __('crm.users.new') }}</a></p>
    <div class="table-wrap">
        <table>
            <thead><tr><th scope="col">{{ __('crm.fields.name') }}</th><th scope="col">{{ __('crm.fields.email') }}</th><th scope="col">{{ __('crm.fields.roles') }}</th><th scope="col">{{ __('crm.2fa.short') }}</th><th scope="col">{{ __('crm.fields.active') }}</th><th scope="col">{{ __('crm.users.last_login') }}</th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                <tr>
                    <td><a href="{{ route('admin.users.edit', $u) }}">{{ $u->name }}</a></td>
                    <td dir="ltr">{{ $u->email }}</td>
                    <td>{{ $u->roles->map(fn ($r) => __('crm.roles.' . $r->name))->join(', ') }}</td>
                    <td>@if ($u->hasTwoFactorEnabled())<span class="badge ok">{{ __('crm.yes') }}</span>@else<span class="badge">{{ __('crm.no') }}</span>@endif</td>
                    <td>@if ($u->is_active)<span class="badge ok">{{ __('crm.yes') }}</span>@else<span class="badge">{{ __('crm.no') }}</span>@endif</td>
                    <td>{{ $u->last_login_at?->format('d/m/Y H:i') ?? '—' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.app>
