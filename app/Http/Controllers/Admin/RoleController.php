<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function index(): Response
    {
        $roles = Role::withCount('permissions')->orderBy('name')->paginate(15);
        return Inertia::render('Admin/Config/Roles/Index', ['roles' => $roles]);
    }

    public function create(): Response { return Inertia::render('Admin/Config/Roles/Create'); }

    public function store(Request $request): RedirectResponse
    {
        Role::create($request->validate(['name' => 'required', 'slug' => 'required|unique:roles,slug', 'description' => 'nullable']));
        return redirect()->route('admin.config.roles.index')->with('success', 'Created.');
    }

    public function show(Role $role): Response { return Inertia::render('Admin/Config/Roles/Show', ['role' => $role]); }

    public function edit(Role $role): Response { return Inertia::render('Admin/Config/Roles/Edit', ['role' => $role]); }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $role->update($request->validate(['name' => 'required', 'slug' => 'required|unique:roles,slug,' . $role->id, 'description' => 'nullable']));
        return redirect()->route('admin.config.roles.index')->with('success', 'Updated.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        $role->delete();
        return redirect()->route('admin.config.roles.index')->with('success', 'Deleted.');
    }

    public function managePermissions(int $id): Response
    {
        $role = Role::with('permissions')->findOrFail($id);
        $permissions = Permission::orderBy('group')->orderBy('name')->get();
        return Inertia::render('Admin/Config/Roles/Permissions', ['role' => $role, 'permissions' => $permissions]);
    }

    public function updatePermissions(Request $request, int $id): RedirectResponse
    {
        $role = Role::findOrFail($id);
        $role->permissions()->sync($request->input('permission_ids', []));
        return back()->with('success', 'Permissions updated.');
    }
}
