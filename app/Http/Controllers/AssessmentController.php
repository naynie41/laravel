<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\Sector;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AssessmentController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Assessment::query()->with('sector:id,name');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where('title', 'ilike', "%{$s}%");
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $assessments = $query->latest()->paginate(15)->withQueryString();

        return Inertia::render('Assessments/Index', [
            'assessments' => $assessments,
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function create(): Response
    {
        $sectors = Sector::where('is_active', true)->select('id', 'name')->orderBy('name')->get();
        return Inertia::render('Assessments/Create', ['sectors' => $sectors]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'sector_id' => ['nullable', 'exists:sectors,id'],
            'status' => ['required', 'in:planned,ongoing,completed,cancelled'],
            'assessment_date' => ['nullable', 'date'],
        ]);

        $validated['created_by'] = auth()->id();
        Assessment::create($validated);

        return redirect()->route('assessments.index')->with('success', 'Assessment created successfully.');
    }

    public function show(Assessment $assessment): Response
    {
        $assessment->load('sector:id,name');

        return Inertia::render('Assessments/Show', ['assessment' => $assessment]);
    }

    public function edit(Assessment $assessment): Response
    {
        $sectors = Sector::where('is_active', true)->select('id', 'name')->orderBy('name')->get();
        return Inertia::render('Assessments/Edit', ['assessment' => $assessment, 'sectors' => $sectors]);
    }

    public function update(Request $request, Assessment $assessment)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'sector_id' => ['nullable', 'exists:sectors,id'],
            'status' => ['required', 'in:planned,ongoing,completed,cancelled'],
            'assessment_date' => ['nullable', 'date'],
        ]);

        $assessment->update($validated);

        return redirect()->route('assessments.index')->with('success', 'Assessment updated successfully.');
    }

    public function destroy(Assessment $assessment)
    {
        $assessment->delete();
        return redirect()->route('assessments.index')->with('success', 'Assessment deleted successfully.');
    }

    public function calendar(): Response
    {
        return Inertia::render('Assessments/Calendar');
    }
}
