<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityTypeController extends Controller
{
    public function index(): Response
    {
        $activityTypes = \App\Models\ActivityType::orderBy('display_order')->paginate(15);

        return Inertia::render('Admin/Config/ActivityTypes/Index', ['activityTypes' => $activityTypes]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Config/ActivityTypes/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:activity_types,slug'],
            'is_active' => ['boolean'],
            'display_order' => ['nullable', 'integer'],
        ]);

        \App\Models\ActivityType::create($validated);

        return redirect()->route('admin.config.activity-types.index')->with('success', 'Activity type created.');
    }

    public function show(\App\Models\ActivityType $activityType): Response
    {
        return Inertia::render('Admin/Config/ActivityTypes/Show', ['activityType' => $activityType]);
    }

    public function edit(\App\Models\ActivityType $activityType): Response
    {
        return Inertia::render('Admin/Config/ActivityTypes/Edit', ['activityType' => $activityType]);
    }

    public function update(Request $request, \App\Models\ActivityType $activityType): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:activity_types,slug,' . $activityType->id],
            'is_active' => ['boolean'],
            'display_order' => ['nullable', 'integer'],
        ]);

        $activityType->update($validated);

        return redirect()->route('admin.config.activity-types.index')->with('success', 'Activity type updated.');
    }

    public function destroy(\App\Models\ActivityType $activityType): RedirectResponse
    {
        $activityType->delete();
        return redirect()->route('admin.config.activity-types.index')->with('success', 'Activity type deleted.');
    }

    public function toggleActive(Request $request, int $id): RedirectResponse
    {
        $activityType = \App\Models\ActivityType::findOrFail($id);
        $activityType->update(['is_active' => !$activityType->is_active]);

        return back()->with('success', 'Activity type toggled.');
    }
}
