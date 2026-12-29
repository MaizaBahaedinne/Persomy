<x-layouts.app :title="__('crm.nav.users')">
    <p class="muted">{{ __('crm.users.shared_help') }}</p>
    <p class="toolbar"><a class="btn primary" href="{{ route('admin.users.create') }}">{{ __('crm.users.new') }}</a></p>
    <div class="table-wrap">
        <table>
            <thead><tr><th scope="col">{{ __('crm.fields.name') }}</th><th scope="col">{{ __('crm.fields.email') }}</th><th scope="col">{{ __('crm.users.crm_access') }}</th><th scope="col">{{ __('crm.fields.roles') }}</th><th scope="col">{{ __('crm.2fa.short') }}</th><th scope="col">{{ __('crm.users.last_login') }}</th></tr></thead>
            <tbody>
            @foreach ($admins as $admin)
                @php($u = $users[$admin->id] ?? null)
                <tr>
                    <td>@if ($u)<a href="{{ route('admin.users.edit', $u) }}">{{ $admin->name }}</a>@else{{ $admin->name }}@endif</td>
                    <td dir="ltr">{{ $admin->email }}</td>
                    <td>
                        @if (!$admin->is_active)
                            <span class="badge">{{ __('crm.users.site_disabled') }}</span>
                        @elseif ($u === null)
                            <form method="post" action="{{ route('admin.users.grant', $admin) }}">@csrf<button class="btn" type="submit">{{ __('crm.users.grant') }}</button></form>
                        @elseif ($u->is_active)
                            <span class="badge ok">{{ __('crm.yes') }}</span>
                        @else
                            <span class="badge">{{ __('crm.no') }}</span>
                        @endif
                    </td>
                    <td>{{ $u ? $u->roles->map(fn ($r) => __('crm.roles.' . $r->name))->join(', ') : '—' }}</td>
                    <td>@if ($u?->hasTwoFactorEnabled())<span class="badge ok">{{ __('crm.yes') }}</span>@else<span class="badge">{{ __('crm.no') }}</span>@endif</td>
                    <td>{{ $u?->last_login_at?->format('d/m/Y H:i') ?? '—' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.app>
