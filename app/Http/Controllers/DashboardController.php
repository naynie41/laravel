<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $user = auth()->user();
        $role = $user?->role ?? 'read_only';

        return match ($role) {
            'super_admin' => $this->adminDashboardPage(),
            'partner' => $this->partnerDashboardPage(),
            'mda' => redirect()->route('mda.dashboard'),
            'commissioner' => $this->commissionerDashboardPage(),
            'desk_officer' => $this->deskOfficerDashboardPage(),
            'security' => $this->securityDashboardPage(),
            'justice' => $this->justiceDashboardPage(),
            default => Inertia::render('Dashboard', ['role' => $role]),
        };
    }

    public function adminDashboardPage(): Response
    {
        return Inertia::render('Admin/Dashboard');
    }

    public function partnerDashboardPage(): Response
    {
        return Inertia::render('Partner/Dashboard');
    }

    public function mdaDashboardPage(): Response
    {
        return redirect()->route('mda.dashboard');
    }

    public function commissionerDashboardPage(): Response
    {
        return Inertia::render('Commissioner/Dashboard');
    }

    public function deskOfficerDashboardPage(): Response
    {
        return redirect()->route('desk-officer.partners.index');
    }

    public function securityDashboardPage(): Response
    {
        return Inertia::render('Security/Dashboard');
    }

    public function justiceDashboardPage(): Response
    {
        return Inertia::render('Justice/Dashboard');
    }
}
