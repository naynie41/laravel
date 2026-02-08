<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AssessmentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AssessmentTypeController extends Controller
{
    public function index(): Response
    {
        $assessmentTypes = AssessmentType::orderBy('display_order')->paginate(15);
        return Inertia::render('Admin/Config/AssessmentTypes/Index', ['assessmentTypes' => $assessmentTypes]);
    }

    public function create(): Response { return Inertia::render('Admin/Config/AssessmentTypes/Create'); }

    public function store(Request $request): RedirectResponse
    {
        AssessmentType::create($request->validate(['name' => 'required', 'slug' => 'required|unique:assessment_types,slug', 'is_active' => 'boolean', 'display_order' => 'nullable|integer']));
        return redirect()->route('admin.config.assessment-types.index')->with('success', 'Created.');
    }

    public function show(AssessmentType $assessmentType): Response { return Inertia::render('Admin/Config/AssessmentTypes/Show', ['assessmentType' => $assessmentType]); }

    public function edit(AssessmentType $assessmentType): Response { return Inertia::render('Admin/Config/AssessmentTypes/Edit', ['assessmentType' => $assessmentType]); }

    public function update(Request $request, AssessmentType $assessmentType): RedirectResponse
    {
        $assessmentType->update($request->validate(['name' => 'required', 'slug' => 'required|unique:assessment_types,slug,' . $assessmentType->id, 'is_active' => 'boolean', 'display_order' => 'nullable|integer']));
        return redirect()->route('admin.config.assessment-types.index')->with('success', 'Updated.');
    }

    public function destroy(AssessmentType $assessmentType): RedirectResponse
    {
        $assessmentType->delete();
        return redirect()->route('admin.config.assessment-types.index')->with('success', 'Deleted.');
    }

    public function toggleActive(int $id): RedirectResponse
    {
        $t = AssessmentType::findOrFail($id);
        $t->update(['is_active' => !$t->is_active]);
        return back()->with('success', 'Toggled.');
    }
}
