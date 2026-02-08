<?php

namespace App\Http\Controllers\MDA;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Partner;
use App\Models\Sector;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityController extends Controller
{
    protected function mdaPartnerIds(): array
    {
        $mdaId = auth()->user()?->organization_partner_id;
        if (!$mdaId) {
            return [];
        }
        return Partner::where('assigned_line_ministry_id', $mdaId)->pluck('id')->toArray();
    }

    public function index(Request $request): Response
    {
        $partnerIds = $this->mdaPartnerIds();
        $query = Activity::whereIn('partner_id', $partnerIds)->with(['partner:id,name,acronym', 'sector:id,name,color']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('title', 'ilike', "%{$s}%")->orWhere('activity_code', 'ilike', "%{$s}%");
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $activities = $query->latest()->paginate(15)->withQueryString();
        $sectors = Sector::where('is_active', true)->select('id', 'name', 'color')->orderBy('name')->get();

        return Inertia::render('MDA/Activities/Index', [
            'activities' => $activities,
            'sectors' => $sectors,
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function create(): Response
    {
        $partnerIds = $this->mdaPartnerIds();
        $partners = Partner::whereIn('id', $partnerIds)->select('id', 'name', 'acronym')->orderBy('name')->get();
        $sectors = Sector::where('is_active', true)->select('id', 'name', 'color')->orderBy('name')->get();

        return Inertia::render('MDA/Activities/Create', ['partners' => $partners, 'sectors' => $sectors]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'partner_id' => ['required', 'exists:partners,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'sector_id' => ['nullable', 'exists:sectors,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'in:planned,ongoing,completed,on_hold,cancelled'],
        ]);

        $validated['created_by'] = auth()->id();
        $validated['created_by_user_id'] = auth()->id();
        Activity::create($validated);

        return redirect()->route('mda.activities.index')->with('success', 'Activity created successfully.');
    }

    public function show(Activity $activity): Response
    {
        $activity->load(['partner:id,name,acronym', 'sector:id,name,color']);

        return Inertia::render('MDA/Activities/Show', ['activity' => $activity]);
    }

    public function edit(Activity $activity): Response
    {
        $partnerIds = $this->mdaPartnerIds();
        $partners = Partner::whereIn('id', $partnerIds)->select('id', 'name', 'acronym')->orderBy('name')->get();
        $sectors = Sector::where('is_active', true)->select('id', 'name', 'color')->orderBy('name')->get();

        return Inertia::render('MDA/Activities/Edit', ['activity' => $activity, 'partners' => $partners, 'sectors' => $sectors]);
    }

    public function update(Request $request, Activity $activity)
    {
        $validated = $request->validate([
            'partner_id' => ['required', 'exists:partners,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'sector_id' => ['nullable', 'exists:sectors,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'in:planned,ongoing,completed,on_hold,cancelled'],
        ]);

        $activity->update($validated);

        return redirect()->route('mda.activities.index')->with('success', 'Activity updated successfully.');
    }

    public function destroy(Activity $activity)
    {
        $activity->delete();
        return redirect()->route('mda.activities.index')->with('success', 'Activity deleted successfully.');
    }
}
