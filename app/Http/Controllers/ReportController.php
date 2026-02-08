<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Partner;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Report::query()->with('partner:id,name,acronym');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('year')) {
            $query->where('year', $request->year);
        }

        $reports = $query->latest()->paginate(15)->withQueryString();

        return Inertia::render('Reports/Index', [
            'reports' => $reports,
            'filters' => $request->only(['status', 'year']),
        ]);
    }

    public function create(): Response
    {
        $partners = Partner::where('status', 'active')->select('id', 'name', 'acronym')->orderBy('name')->get();
        return Inertia::render('Reports/Create', ['partners' => $partners]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'partner_id' => ['required', 'exists:partners,id'],
            'report_code' => ['required', 'string', 'max:50', 'unique:reports,report_code'],
            'report_period' => ['required', 'string'],
            'report_type' => ['required', 'in:monthly,quarterly,annual,sitrep,ad_hoc'],
            'year' => ['required', 'integer'],
            'quarter' => ['nullable', 'integer', 'between:1,4'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'due_date' => ['required', 'date'],
            'status' => ['required', 'in:pending,submitted,approved,overdue,rejected'],
        ]);

        $validated['created_by'] = auth()->id();
        Report::create($validated);

        return redirect()->route('reports.index')->with('success', 'Report created successfully.');
    }

    public function show(Report $report): Response
    {
        $report->load('partner:id,name,acronym');

        return Inertia::render('Reports/Show', ['report' => $report]);
    }

    public function edit(Report $report): Response
    {
        $partners = Partner::where('status', 'active')->select('id', 'name', 'acronym')->orderBy('name')->get();
        return Inertia::render('Reports/Edit', ['report' => $report, 'partners' => $partners]);
    }

    public function update(Request $request, Report $report)
    {
        $validated = $request->validate([
            'partner_id' => ['required', 'exists:partners,id'],
            'report_code' => ['required', 'string', 'max:50', 'unique:reports,report_code,' . $report->id],
            'report_period' => ['required', 'string'],
            'report_type' => ['required', 'in:monthly,quarterly,annual,sitrep,ad_hoc'],
            'year' => ['required', 'integer'],
            'quarter' => ['nullable', 'integer', 'between:1,4'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'due_date' => ['required', 'date'],
            'status' => ['required', 'in:pending,submitted,approved,overdue,rejected'],
        ]);

        $report->update($validated);

        return redirect()->route('reports.index')->with('success', 'Report updated successfully.');
    }

    public function destroy(Report $report)
    {
        $report->delete();
        return redirect()->route('reports.index')->with('success', 'Report deleted successfully.');
    }

    public function dashboard(): Response
    {
        return Inertia::render('Reports/Dashboard');
    }
}
