<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Status;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StatusController extends Controller
{
    public function index(): Response
    {
        $statuses = Status::orderBy('type')->orderBy('display_order')->paginate(15);
        return Inertia::render('Admin/Config/Statuses/Index', ['statuses' => $statuses]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Config/Statuses/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        Status::create($request->validate(['name' => 'required', 'type' => 'required', 'color' => 'nullable', 'is_active' => 'boolean', 'display_order' => 'nullable|integer']));
        return redirect()->route('admin.config.statuses.index')->with('success', 'Created.');
    }

    public function show(Status $status): Response
    {
        return Inertia::render('Admin/Config/Statuses/Show', ['status' => $status]);
    }

    public function edit(Status $status): Response
    {
        return Inertia::render('Admin/Config/Statuses/Edit', ['status' => $status]);
    }

    public function update(Request $request, Status $status): RedirectResponse
    {
        $status->update($request->validate(['name' => 'required', 'type' => 'required', 'color' => 'nullable', 'is_active' => 'boolean', 'display_order' => 'nullable|integer']));
        return redirect()->route('admin.config.statuses.index')->with('success', 'Updated.');
    }

    public function destroy(Status $status): RedirectResponse
    {
        $status->delete();
        return redirect()->route('admin.config.statuses.index')->with('success', 'Deleted.');
    }

    public function updateTransitions(Request $request, int $id): RedirectResponse
    {
        $status = Status::findOrFail($id);
        $status->update(['allowed_transitions' => $request->input('allowed_transitions', [])]);
        return back()->with('success', 'Transitions updated.');
    }
}
