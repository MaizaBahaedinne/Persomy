<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', ['users' => User::query()->with('roles')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['locale' => 'fr', 'is_active' => true]), 'roles' => Permissions::ROLES, 'locales' => SetLocale::LOCALES]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $user = User::query()->create($data + ['password' => Hash::make($request->string('password'))]);
        $user->syncRoles($data['roles']);
        AuditLog::record('roles.synced', $user, [], ['roles' => $data['roles']]);
        return redirect()->route('admin.users.index')->with('status', __('crm.saved'));
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user, 'roles' => Permissions::ROLES, 'locales' => SetLocale::LOCALES]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);
        // Garde-fou : il doit toujours rester un super admin actif, et on ne se désactive pas soi-même.
        $removingSuper = $user->hasRole('super-admin') && (!in_array('super-admin', $data['roles'], true) || !$data['is_active']);
        if ($removingSuper && User::role('super-admin')->where('is_active', true)->count() <= 1) {
            return back()->withErrors(['roles' => __('crm.users.last_super_admin')])->withInput();
        }
        if ($user->is($request->user()) && !$data['is_active']) {
            return back()->withErrors(['is_active' => __('crm.users.self_disable')])->withInput();
        }
        $user->update(collect($data)->except('roles')->all());
        if ($request->filled('password')) {
            $user->update(['password' => Hash::make($request->string('password'))]);
        }
        $before = $user->getRoleNames()->all();
        $user->syncRoles($data['roles']);
        if ($before != $data['roles']) {
            AuditLog::record('roles.synced', $user, ['roles' => $before], ['roles' => $data['roles']]);
        }
        return redirect()->route('admin.users.index')->with('status', __('crm.saved'));
    }

    public function resetTwoFactor(User $user): RedirectResponse
    {
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        AuditLog::record('auth.2fa_reset', $user);
        return back()->with('status', __('crm.users.2fa_reset'));
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, ?User $user): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'locale' => ['required', Rule::in(array_keys(SetLocale::LOCALES))],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [Rule::in(array_keys(Permissions::ROLES))],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(12)->letters()->numbers()],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['roles'] = array_values(array_unique($data['roles']));
        unset($data['password']);
        return $data;
    }
}
