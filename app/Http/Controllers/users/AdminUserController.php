<?php

namespace App\Http\Controllers\users;

use App\Http\Controllers\Controller;
use App\Models\PanelAdminRole;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\PanelPermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    public function index()
    {
        PanelPermissions::ensureDefaults();
        $users = User::query()->with('panelRole')->orderBy('id')->get();

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        PanelPermissions::ensureDefaults();
        $panelRoles = PanelAdminRole::query()->orderByDesc('is_system')->orderBy('name')->get();

        return view('admin.users.create', compact('panelRoles'));
    }

    public function add(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'panel_role_id' => 'required|exists:panel_admin_roles,id',
            'two_factor_required' => 'nullable|boolean',
        ]);

        $role = PanelAdminRole::query()->findOrFail($validated['panel_role_id']);

        if ($role->isAdminRole() && !$request->user()?->isAdmin()) {
            abort(403, __('messages.rbac.forbidden'));
        }

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'panel_role_id' => $role->id,
            'is_admin' => $role->isAdminRole(),
            'two_factor_required' => $request->boolean('two_factor_required'),
        ]);

        AuditLogger::log(
            'users.created',
            "Created panel user '{$user->email}' with role '{$role->name}'",
            'user',
            $user->id,
            ['role' => $role->slug, 'two_factor_required' => $user->two_factor_required],
            'success'
        );

        return redirect()->route('admin.users')->with('success', __('messages.flash.user_added'));
    }

    public function edit($id)
    {
        PanelPermissions::ensureDefaults();
        $user = User::query()->with('panelRole')->findOrFail($id);
        $panelRoles = PanelAdminRole::query()->orderByDesc('is_system')->orderBy('name')->get();

        return view('admin.users.edit', compact('user', 'panelRoles'));
    }

    public function update(Request $request, $id)
    {
        $user = User::query()->with('panelRole')->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:8|confirmed',
            'panel_role_id' => 'required|exists:panel_admin_roles,id',
            'two_factor_required' => 'nullable|boolean',
        ]);

        $role = PanelAdminRole::query()->findOrFail($validated['panel_role_id']);

        if (($user->isAdmin() || $role->isAdminRole()) && !$request->user()?->isAdmin()) {
            abort(403, __('messages.rbac.forbidden'));
        }

        // Prevent demoting the last admin user
        if ($user->isAdmin() && !$role->isAdminRole() && $this->countAdmins() <= 1) {
            return back()->with('error', __('messages.rbac.cannot_demote_last_admin'));
        }

        $oldForce = (bool) $user->two_factor_required;
        $newForce = $request->boolean('two_factor_required');

        $userData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'panel_role_id' => $role->id,
            'is_admin' => $role->isAdminRole(),
            'two_factor_required' => $newForce,
        ];

        if ($request->filled('password')) {
            $userData['password'] = Hash::make($validated['password']);
        }

        $user->update($userData);

        AuditLogger::log(
            'users.updated',
            "Updated panel user '{$user->email}' (role: '{$role->name}')",
            'user',
            $user->id,
            [
                'role' => $role->slug,
                'two_factor_required' => $newForce,
                'password_changed' => $request->filled('password'),
            ],
            'info'
        );

        if ($oldForce !== $newForce) {
            AuditLogger::log(
                $newForce ? 'users.2fa_forced' : 'users.2fa_unforced',
                ($newForce ? 'Required' : 'Removed requirement for') . " 2FA on user '{$user->email}'",
                'user',
                $user->id,
                null,
                'warning'
            );
        }

        return redirect()->route('admin.users')->with('success', __('messages.flash.user_updated'));
    }

    public function resetTwoFactor(Request $request, $id)
    {
        $user = User::query()->findOrFail($id);

        if ($user->isAdmin() && !$request->user()?->isAdmin()) {
            abort(403, __('messages.rbac.forbidden'));
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();

        AuditLogger::log(
            'users.2fa_reset',
            "Reset 2FA configuration for user '{$user->email}'",
            'user',
            $user->id,
            null,
            'warning'
        );

        return redirect()->route('admin.users.edit', $user->id)->with('success', __('messages.two_factor.admin_reset_success'));
    }

    public function delete(Request $request, $id)
    {
        $user = User::query()->findOrFail($id);

        if ($user->isAdmin() && !$request->user()?->isAdmin()) {
            abort(403, __('messages.rbac.forbidden'));
        }

        if ((int) Auth::id() === (int) $user->id) {
            return redirect()->route('admin.users')->with('error', __('messages.rbac.cannot_delete_self'));
        }

        if ($user->isAdmin() && $this->countAdmins() <= 1) {
            return redirect()->route('admin.users')->with('error', __('messages.rbac.cannot_delete_last_admin'));
        }

        $email = $user->email;
        $uid = $user->id;
        $user->delete();

        AuditLogger::log(
            'users.deleted',
            "Deleted panel user '{$email}'",
            'user',
            $uid,
            null,
            'warning'
        );

        return redirect()->route('admin.users')->with('success', __('messages.flash.user_deleted'));
    }

    private function countAdmins(): int
    {
        return User::query()->get()->filter(static fn (User $u): bool => $u->isAdmin())->count();
    }
}
