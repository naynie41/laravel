<?php

namespace App\Http\Controllers\MDA;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Partner;
use App\Models\Report;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $partnerId = auth()->user()?->organization_partner_id;
        if (!$partnerId) {
            return Inertia::render('MDA/Dashboard', [
                'stats' => ['activities' => 0, 'partners' => 0, 'reports' => 0],
            ]);
        }

        $stats = [
            'activities' => Activity::where('partner_id', $partnerId)->count(),
            'partners' => Partner::where('assigned_line_ministry_id', $partnerId)->count(),
            'reports' => Report::where('partner_id', $partnerId)->count(),
        ];

        return Inertia::render('MDA/Dashboard', ['stats' => $stats]);
    }
}
