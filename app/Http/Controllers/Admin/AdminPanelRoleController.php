<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PanelAdminRole;
use App\Support\AuditLogger;
use App\Support\PanelPermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminPanelRoleController extends Controller
{
    public function index()
    {
        PanelPermissions::ensureDefaults();
        $roles = PanelAdminRole::query()->withCount('users')->orderByDesc('is_system')->orderBy('name')->get();
        $groupedPermissions = PanelPermissions::grouped();

        return view('admin.panel-roles.index', compact('roles', 'groupedPermissions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:panel_admin_roles,name',
            'description' => 'nullable|string|max:255',
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'permissions' => 'nullable|array',
            'permissions.*' => 'string',
        ]);

        $slug = Str::slug($validated['name']);
        if ($slug === '' || $slug === 'admin') {
            $slug = 'role-' . Str::lower(Str::random(6));
        }
        $baseSlug = $slug;
        $idx = 2;
        while (PanelAdminRole::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $idx++;
        }

        $permissions = array_values(array_filter(
            PanelPermissions::sanitize($validated['permissions'] ?? []),
            static fn (string $p): bool => $p !== '*'
        ));

        $role = PanelAdminRole::query()->create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'color' => $validated['color'] ?? '#0d6efd',
            'is_system' => false,
            'permissions' => $permissions,
        ]);

        AuditLogger::log(
            'panel_roles.created',
            "Created panel role '{$role->name}'",
            'panel_role',
            $role->id,
            ['name' => $role->name, 'permissions' => $permissions],
            'success'
        );

        return redirect()->route('admin.panel-roles')->with('success', __('messages.panel_roles.created'));
    }

    public function update(Request $request, PanelAdminRole $role)
    {
        if ($role->is_system && !$request->user()?->isAdmin()) {
            abort(403, __('messages.rbac.forbidden'));
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:panel_admin_roles,name,' . $role->id,
            'description' => 'nullable|string|max:255',
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'permissions' => 'nullable|array',
            'permissions.*' => 'string',
        ]);

        $permissions = $role->is_system
            ? ['*']
            : array_values(array_filter(
                PanelPermissions::sanitize($validated['permissions'] ?? []),
                static fn (string $p): bool => $p !== '*'
            ));

        $role->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'color' => $validated['color'] ?? $role->color,
            'permissions' => $permissions,
        ]);

        AuditLogger::log(
            'panel_roles.updated',
            "Updated panel role '{$role->name}'",
            'panel_role',
            $role->id,
            ['name' => $role->name, 'permissions' => $permissions],
            'info'
        );

        return redirect()->route('admin.panel-roles')->with('success', __('messages.panel_roles.updated'));
    }

    public function destroy(PanelAdminRole $role)
    {
        if ($role->is_system) {
            return redirect()->route('admin.panel-roles')->with('error', __('messages.panel_roles.cannot_delete_system'));
        }

        if ($role->users()->exists()) {
            return redirect()->route('admin.panel-roles')->with('error', __('messages.panel_roles.cannot_delete_assigned'));
        }

        $name = $role->name;
        $id = $role->id;
        $role->delete();

        AuditLogger::log(
            'panel_roles.deleted',
            "Deleted panel role '{$name}'",
            'panel_role',
            $id,
            ['name' => $name],
            'warning'
        );

        return redirect()->route('admin.panel-roles')->with('success', __('messages.panel_roles.deleted'));
    }
}
