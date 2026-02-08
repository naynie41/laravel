<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SectorController extends Controller
{
    public function index(): Response
    {
        $sectors = Sector::with('clusterLead:id,name')->orderBy('name')->paginate(15);
        return Inertia::render('Admin/Config/Sectors/Index', ['sectors' => $sectors]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Config/Sectors/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        Sector::create($request->validate(['name' => 'required', 'color' => 'nullable', 'acronym' => 'nullable', 'is_active' => 'boolean']));
        return redirect()->route('admin.config.sectors.index')->with('success', 'Created.');
    }

    public function show(Sector $sector): Response
    {
        return Inertia::render('Admin/Config/Sectors/Show', ['sector' => $sector]);
    }

    public function edit(Sector $sector): Response
    {
        return Inertia::render('Admin/Config/Sectors/Edit', ['sector' => $sector]);
    }

    public function update(Request $request, Sector $sector): RedirectResponse
    {
        $sector->update($request->validate(['name' => 'required', 'color' => 'nullable', 'acronym' => 'nullable', 'is_active' => 'boolean', 'cluster_lead_id' => 'nullable|exists:users,id']));
        return redirect()->route('admin.config.sectors.index')->with('success', 'Updated.');
    }

    public function destroy(Sector $sector): RedirectResponse
    {
        $sector->delete();
        return redirect()->route('admin.config.sectors.index')->with('success', 'Deleted.');
    }

    public function assignClusterLead(Request $request, int $id): RedirectResponse
    {
        $sector = Sector::findOrFail($id);
        $sector->update(['cluster_lead_id' => $request->input('cluster_lead_id')]);
        return back()->with('success', 'Cluster lead assigned.');
    }

    public function getSubSectors(int $id): Response
    {
        $sector = Sector::findOrFail($id);
        return Inertia::render('Admin/Config/Sectors/SubSectors', ['sector' => $sector]);
    }
}
