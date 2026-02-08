<?php

namespace App\Http\Controllers;

use App\Models\Partner;
use App\Models\Activity;
use App\Models\SecurityAlert;
use App\Models\Assessment;
use App\Models\Report;
use App\Models\Sector;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class WelcomeController extends Controller
{
    public function landing(): Response
    {
        // Active partners
        $activePartners = Partner::where('status', 'active')->count();
        $totalPartners = Partner::count();
        $newPartners = Partner::where('created_at', '>=', Carbon::now()->subMonth())->count();
        
        // Top implementing partners (by activity count)
        $topPartners = Partner::withCount('activities')
            ->orderBy('activities_count', 'desc')
            ->take(5)
            ->get()
            ->map(fn($p) => [
                'name' => $p->name,
                'acronym' => $p->acronym,
                'activities_count' => $p->activities_count,
            ]);

        // Sector coverage (top sectors by activity count)
        $sectorsByActivity = Sector::withCount('activities')
            ->orderBy('activities_count', 'desc')
            ->take(5)
            ->get()
            ->map(fn($s) => [
                'name' => $s->name,
                'count' => $s->activities_count,
            ]);

        // Latest assessments by sector
        $latestAssessments = Assessment::with(['sector:id,name'])
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get()
            ->pluck('sector.name')
            ->unique()
            ->values();

        // Ongoing assessments
        $ongoingAssessments = Assessment::where('status', 'ongoing')
            ->with('sector:id,name')
            ->take(5)
            ->get()
            ->pluck('sector.name')
            ->unique()
            ->values();

        // Upcoming assessments (planned)
        $upcomingAssessments = Assessment::where('status', 'planned')
            ->where('assessment_date', '>=', Carbon::now())
            ->orderBy('assessment_date', 'asc')
            ->take(5)
            ->get();

        // Latest activities by sector
        $latestActivities = Activity::with(['sector:id,name'])
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get()
            ->pluck('sector.name')
            ->unique()
            ->values();

        // Planned activities
        $plannedActivities = Activity::where('status', 'planned')
            ->with('sector:id,name')
            ->take(5)
            ->get()
            ->pluck('sector.name')
            ->unique()
            ->values();

        // Activity progress stats
        $activitiesByStatus = Activity::select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $completedActivities = Activity::where('status', 'completed')->count();

        // Reporting stats
        $currentYear = Carbon::now()->year;
        $currentQuarter = ceil(Carbon::now()->month / 3);
        
        $quarterlyReports = Report::where('year', $currentYear)
            ->where('quarter', $currentQuarter)
            ->get();
        
        $submittedCount = $quarterlyReports->where('status', 'submitted')->count();
        $pendingCount = $quarterlyReports->where('status', 'pending')->count();
        $overdueCount = $quarterlyReports->where('status', 'overdue')->count();
        $totalQuarterly = $quarterlyReports->count();
        $submissionPercentage = $totalQuarterly > 0 
            ? round(($submittedCount / $totalQuarterly) * 100) 
            : 0;

        $latestReport = Report::where('status', 'submitted')
            ->orderBy('submission_date', 'desc')
            ->first();

        // Total beneficiaries
        $totalBeneficiaries = Activity::sum('beneficiaries_reached') ?? 0;
        $beneficiariesFormatted = $totalBeneficiaries >= 1000000 
            ? number_format($totalBeneficiaries / 1000000, 2) . 'M'
            : number_format($totalBeneficiaries / 1000, 0) . 'K';

        // Recent security alerts
        $recentAlerts = SecurityAlert::orderBy('alert_date', 'desc')
            ->take(4)
            ->get()
            ->map(fn($alert) => [
                'date' => Carbon::parse($alert->alert_date)->format('d M Y'),
                'title' => $alert->title,
            ]);

        // Map activities count
        $mapActivitiesCount = Activity::whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->count();

        return Inertia::render('Landing', [
            'activePartners' => $activePartners,
            'totalPartners' => $totalPartners,
            'newPartners' => $newPartners,
            'topPartners' => $topPartners,
            'sectorsByActivity' => $sectorsByActivity,
            'latestAssessments' => $latestAssessments,
            'ongoingAssessments' => $ongoingAssessments,
            'upcomingAssessments' => $upcomingAssessments,
            'latestActivities' => $latestActivities,
            'plannedActivities' => $plannedActivities,
            'activitiesByStatus' => $activitiesByStatus,
            'completedActivities' => $completedActivities,
            'submissionPercentage' => $submissionPercentage,
            'submittedCount' => $submittedCount,
            'pendingCount' => $pendingCount,
            'overdueCount' => $overdueCount,
            'latestReportDate' => $latestReport ? Carbon::parse($latestReport->submission_date)->format('d F Y') : null,
            'totalBeneficiaries' => $beneficiariesFormatted,
            'recentAlerts' => $recentAlerts,
            'mapActivitiesCount' => $mapActivitiesCount,
            'canLogin' => \Route::has('login'),
            'canRegister' => \Route::has('register'),
        ]);
    }
}