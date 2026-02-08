<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CalendarConfig;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarConfigurationController extends Controller
{
    public function index(): Response
    {
        $configs = CalendarConfig::orderBy('key')->paginate(15);
        return Inertia::render('Admin/Config/CalendarConfigs/Index', ['configs' => $configs]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Config/CalendarConfigs/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        CalendarConfig::create($request->validate(['key' => 'required|unique:calendar_configs,key', 'value' => 'nullable', 'description' => 'nullable']));
        return redirect()->route('admin.config.calendar-configs.index')->with('success', 'Created.');
    }

    public function show(CalendarConfig $calendarConfig): Response
    {
        return Inertia::render('Admin/Config/CalendarConfigs/Show', ['config' => $calendarConfig]);
    }

    public function edit(CalendarConfig $calendarConfig): Response
    {
        return Inertia::render('Admin/Config/CalendarConfigs/Edit', ['config' => $calendarConfig]);
    }

    public function update(Request $request, CalendarConfig $calendarConfig): RedirectResponse
    {
        $calendarConfig->update($request->validate(['key' => 'required|unique:calendar_configs,key,' . $calendarConfig->id, 'value' => 'nullable', 'description' => 'nullable']));
        return redirect()->route('admin.config.calendar-configs.index')->with('success', 'Updated.');
    }

    public function destroy(CalendarConfig $calendarConfig): RedirectResponse
    {
        $calendarConfig->delete();
        return redirect()->route('admin.config.calendar-configs.index')->with('success', 'Deleted.');
    }
}
