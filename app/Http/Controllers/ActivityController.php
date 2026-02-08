<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Sector;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Activity::query()->with(['partner:id,name,acronym', 'sector:id,name,color', 'state:id,name']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('title', 'ilike', "%{$s}%")
                    ->orWhere('activity_code', 'ilike', "%{$s}%");
            });
        }
        if ($request->filled('sector')) {
            $query->where('sector_id', $request->sector);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $activities = $query->latest()->paginate(15)->withQueryString();
        $sectors = Sector::where('is_active', true)->select('id', 'name', 'color')->orderBy('name')->get();

        return Inertia::render('Activities/Index', [
            'activities' => $activities,
            'sectors' => $sectors,
            'filters' => $request->only(['search', 'sector', 'status']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Activities/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'sector_id' => ['nullable', 'exists:sectors,id'],
            'state_id' => ['nullable', 'exists:states,id'],
            'activity_type' => ['nullable', 'string'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'in:planned,ongoing,completed,on_hold,cancelled'],
        ]);

        $validated['partner_id'] = auth()->user()?->organization_partner_id ?? 1;
        Activity::create($validated);

        return redirect()->route('activities.index')->with('success', 'Activity created successfully.');
    }

    public function show(Activity $activity): Response
    {
        $activity->load(['partner:id,name,acronym', 'sector:id,name,color', 'state:id,name']);

        return Inertia::render('Activities/Show', ['activity' => $activity]);
    }

    public function edit(Activity $activity): Response
    {
        return Inertia::render('Activities/Edit', ['activity' => $activity]);
    }

    public function update(Request $request, Activity $activity)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'sector_id' => ['nullable', 'exists:sectors,id'],
            'state_id' => ['nullable', 'exists:states,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'in:planned,ongoing,completed,on_hold,cancelled'],
        ]);

        $activity->update($validated);

        return redirect()->route('activities.index')->with('success', 'Activity updated successfully.');
    }

    public function destroy(Activity $activity)
    {
        $activity->delete();
        return redirect()->route('activities.index')->with('success', 'Activity deleted successfully.');
    }

    public function calendar(): Response
    {
        return Inertia::render('Assessments/Calendar');
    }
}
