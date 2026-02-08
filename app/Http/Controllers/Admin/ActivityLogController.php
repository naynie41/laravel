<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        $query = ActivityLog::query();

        if ($request->filled('log_name')) {
            $query->where('log_name', $request->log_name);
        }

        $logs = $query->latest()->paginate(20)->withQueryString();

        return Inertia::render('Admin/Logs/Index', ['logs' => $logs, 'filters' => $request->only(['log_name'])]);
    }

    public function show(int $id): Response
    {
        $log = ActivityLog::findOrFail($id);
        return Inertia::render('Admin/Logs/Show', ['log' => $log]);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = ActivityLog::query();
        if ($request->filled('log_name')) {
            $query->where('log_name', $request->log_name);
        }
        $logs = $query->latest()->limit(1000)->get();

        return response()->streamDownload(function () use ($logs) {
            echo json_encode($logs->toArray(), JSON_PRETTY_PRINT);
        }, 'activity-logs-' . date('Y-m-d') . '.json', ['Content-Type' => 'application/json']);
    }
}
