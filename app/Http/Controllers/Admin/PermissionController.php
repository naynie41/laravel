<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PermissionController extends Controller
{
    public function index(): Response
    {
        $permissions = Permission::orderBy('group')->orderBy('name')->paginate(15);
        return Inertia::render('Admin/Config/Permissions/Index', ['permissions' => $permissions]);
    }

    public function create(): Response { return Inertia::render('Admin/Config/Permissions/Create'); }

    public function store(Request $request): RedirectResponse
    {
        Permission::create($request->validate(['name' => 'required', 'slug' => 'required|unique:permissions,slug', 'group' => 'nullable']));
        return redirect()->route('admin.config.permissions.index')->with('success', 'Created.');
    }
}
