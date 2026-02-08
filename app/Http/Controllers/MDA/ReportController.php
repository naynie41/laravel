<?php

namespace App\Http\Controllers\MDA;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Models\Report;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $mdaId = auth()->user()?->organization_partner_id;
        $partnerIds = $mdaId ? Partner::where('assigned_line_ministry_id', $mdaId)->pluck('id')->toArray() : [];

        $query = Report::whereIn('partner_id', $partnerIds)->with('partner:id,name,acronym');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $reports = $query->latest()->paginate(15)->withQueryString();

        return Inertia::render('MDA/Reports/Index', [
            'reports' => $reports,
            'filters' => $request->only(['status']),
        ]);
    }
}
