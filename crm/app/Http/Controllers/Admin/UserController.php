<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Models\AuditLog;
use App\Models\Site\Admin;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Utilisateurs = comptes administrateurs du site (table `admins`) auxquels on donne un accès au CRM.
 * Nom, e-mail et mot de passe sont communs au site et au CRM ; rôles, langue et accès sont propres au CRM.
 */
class UserController extends Controller
{
    public function index(): View
    {
        $users = User::query()->with(['roles', 'admin'])->get()->keyBy('admin_id');
        $admins = Admin::query()->orderBy('name')->get();
        return view('admin.users.index', ['admins' => $admins, 'users' => $users]);
    }

    public function create(): View
    {
        return view('admin.users.form', $this->formData(new User(['locale' => 'fr', 'is_active' => true])));
    }

    /** Crée le compte sur le site (table admins) et son accès CRM. */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $user = DB::transaction(function () use ($data, $request): User {
            $admin = Admin::register($data['email'], $data['name'], $request->string('password')->toString());
            $user = User::query()->create(['admin_id' => $admin->id, 'locale' => $data['locale'], 'is_active' => $data['is_active']]);
            $user->setRelation('admin', $admin);
            return $user;
        });
        $user->syncRoles($data['roles']);
        AuditLog::record('roles.synced', $user, [], ['roles' => $data['roles']]);
        return redirect()->route('admin.users.index')->with('status', __('crm.saved'));
    }

    /** Donne l'accès au CRM à un compte du site qui n'en a pas encore (sans rôle : à compléter ensuite). */
    public function grant(Admin $admin): RedirectResponse
    {
        $user = User::query()->firstOrCreate(['admin_id' => $admin->id], ['locale' => 'fr', 'is_active' => true]);
        AuditLog::record('users.access_granted', $user);
        return redirect()->route('admin.users.edit', $user);
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', $this->formData($user));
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
        $user->admin->update(['name' => $data['name'], 'email' => $data['email']]);
        if ($request->filled('password')) {
            $user->setSharedPassword($request->string('password')->toString());
        }
        $user->update(['locale' => $data['locale'], 'is_active' => $data['is_active']]);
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
    private function formData(User $user): array
    {
        return ['user' => $user, 'roles' => Permissions::ROLES, 'locales' => SetLocale::LOCALES];
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, ?User $user): array
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('site.admins', 'email')->ignore($user?->admin_id)],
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
