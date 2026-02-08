<?php

namespace App\Http\Controllers;

use App\Models\SecurityAlert;
use App\Models\State;
use App\Models\Lga;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SecurityAlertController extends Controller
{
    public function index(Request $request): Response
    {
        $query = SecurityAlert::query()->with(['state:id,name', 'lga:id,name']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where('title', 'ilike', "%{$s}%");
        }
        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }

        $alerts = $query->latest('alert_date')->paginate(15)->withQueryString();

        return Inertia::render('SecurityAlerts/Index', [
            'alerts' => $alerts,
            'filters' => $request->only(['search', 'severity']),
        ]);
    }

    public function create(): Response
    {
        $states = State::where('is_active', true)->select('id', 'name')->orderBy('name')->get();
        return Inertia::render('SecurityAlerts/Create', ['states' => $states]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'severity' => ['required', 'in:low,medium,high,critical'],
            'alert_date' => ['required', 'date'],
            'state_id' => ['nullable', 'exists:states,id'],
            'lga_id' => ['nullable', 'exists:lgas,id'],
        ]);

        $validated['created_by'] = auth()->id();
        SecurityAlert::create($validated);

        return redirect()->route('security-alerts.index')->with('success', 'Security alert created successfully.');
    }

    public function show(SecurityAlert $securityAlert): Response
    {
        $securityAlert->load(['state:id,name', 'lga:id,name']);

        return Inertia::render('SecurityAlerts/Show', ['alert' => $securityAlert]);
    }

    public function edit(SecurityAlert $securityAlert): Response
    {
        $states = State::where('is_active', true)->select('id', 'name')->orderBy('name')->get();
        return Inertia::render('SecurityAlerts/Edit', ['alert' => $securityAlert, 'states' => $states]);
    }

    public function update(Request $request, SecurityAlert $securityAlert)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'severity' => ['required', 'in:low,medium,high,critical'],
            'alert_date' => ['required', 'date'],
            'state_id' => ['nullable', 'exists:states,id'],
            'lga_id' => ['nullable', 'exists:lgas,id'],
        ]);

        $securityAlert->update($validated);

        return redirect()->route('security-alerts.index')->with('success', 'Security alert updated successfully.');
    }

    public function destroy(SecurityAlert $securityAlert)
    {
        $securityAlert->delete();
        return redirect()->route('security-alerts.index')->with('success', 'Security alert deleted successfully.');
    }
}
