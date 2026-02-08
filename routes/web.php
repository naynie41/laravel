<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', [\App\Http\Controllers\WelcomeController::class, 'landing']);

Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])
    ->middleware(['auth', 'verified', 'check.suspension'])
    ->name('dashboard');

Route::middleware(['auth', 'check.suspension'])->group(function () {
    // Role-specific dashboard routes (ZIMS)
    Route::get('/admin/dashboard', [\App\Http\Controllers\DashboardController::class, 'adminDashboardPage'])
        ->middleware(['role:super_admin'])->name('admin.dashboard');
    Route::get('/partner/dashboard', [\App\Http\Controllers\DashboardController::class, 'partnerDashboardPage'])
        ->middleware(['role:partner'])->name('partner.dashboard');
    Route::get('/mda/dashboard', [\App\Http\Controllers\MDA\DashboardController::class, 'index'])
        ->middleware(['role:mda'])->name('mda.dashboard');
    Route::get('/commissioner/dashboard', [\App\Http\Controllers\DashboardController::class, 'commissionerDashboardPage'])
        ->middleware(['role:commissioner'])->name('commissioner.dashboard');

    // MDA dashboard and management (role:mda)
    Route::middleware(['role:mda'])->prefix('mda')->name('mda.')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\MDA\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/partners', [\App\Http\Controllers\MDA\PartnerController::class, 'index'])->name('partners.index');
        Route::get('/partners/{partner}', [\App\Http\Controllers\MDA\PartnerController::class, 'show'])->name('partners.show');
        Route::get('/activities', [\App\Http\Controllers\MDA\ActivityController::class, 'index'])->name('activities.index');
        Route::get('/activities/create', [\App\Http\Controllers\MDA\ActivityController::class, 'create'])->name('activities.create');
        Route::post('/activities', [\App\Http\Controllers\MDA\ActivityController::class, 'store'])->name('activities.store');
        Route::get('/activities/{activity}', [\App\Http\Controllers\MDA\ActivityController::class, 'show'])->name('activities.show');
        Route::get('/activities/{activity}/edit', [\App\Http\Controllers\MDA\ActivityController::class, 'edit'])->name('activities.edit');
        Route::put('/activities/{activity}', [\App\Http\Controllers\MDA\ActivityController::class, 'update'])->name('activities.update');
        Route::delete('/activities/{activity}', [\App\Http\Controllers\MDA\ActivityController::class, 'destroy'])->name('activities.destroy');
        Route::get('/reports', [\App\Http\Controllers\MDA\ReportController::class, 'index'])->name('reports.index');
        Route::get('/mous', [\App\Http\Controllers\MDA\MouController::class, 'index'])->name('mous.index');
        Route::get('/mous/{mou}', [\App\Http\Controllers\MDA\MouController::class, 'show'])->name('mous.show');
        Route::get('/calendar', [\App\Http\Controllers\MDA\CalendarController::class, 'index'])->name('calendar.index');
        Route::get('/analytics', [\App\Http\Controllers\MDA\AnalyticsController::class, 'index'])->name('analytics.index');
    });
    Route::post('/activity-invitations/{id}/accept', [\App\Http\Controllers\MDA\ActivityInvitationController::class, 'accept'])
        ->middleware(['auth', 'role:mda'])->name('activity-invitations.accept');
    Route::post('/activity-invitations/{id}/decline', [\App\Http\Controllers\MDA\ActivityInvitationController::class, 'decline'])
        ->middleware(['auth', 'role:mda'])->name('activity-invitations.decline');
    Route::get('/desk-officer/dashboard', [\App\Http\Controllers\DashboardController::class, 'deskOfficerDashboardPage'])
        ->middleware(['role:desk_officer'])->name('desk-officer.dashboard');

    // Desk Officer: partner assignment to MDAs
    Route::middleware(['role:desk_officer'])->prefix('desk-officer')->name('desk-officer.')->group(function () {
        Route::get('partners', [\App\Http\Controllers\DeskOfficer\PartnerAssignmentController::class, 'index'])->name('partners.index');
        Route::post('partners/{partnerId}/assign', [\App\Http\Controllers\DeskOfficer\PartnerAssignmentController::class, 'assignToMDA'])->name('partners.assign');
        Route::post('partners/{partnerId}/unassign', [\App\Http\Controllers\DeskOfficer\PartnerAssignmentController::class, 'unassignFromMDA'])->name('partners.unassign');
        Route::post('partners/{partnerId}/reassign', [\App\Http\Controllers\DeskOfficer\PartnerAssignmentController::class, 'reassign'])->name('partners.reassign');
        Route::post('partners/bulk-assign', [\App\Http\Controllers\DeskOfficer\PartnerAssignmentController::class, 'bulkAssign'])->name('partners.bulk-assign');
    });
    Route::get('/security/dashboard', [\App\Http\Controllers\DashboardController::class, 'securityDashboardPage'])
        ->middleware(['role:security'])->name('security.dashboard');
    Route::get('/justice/dashboard', [\App\Http\Controllers\DashboardController::class, 'justiceDashboardPage'])
        ->middleware(['role:justice'])->name('justice.dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Settings hub (profile, system configuration for super_admin)
    Route::get('/settings', [\App\Http\Controllers\SettingsController::class, 'index'])->name('settings.index');

    // Notifications (all authenticated users)
    Route::get('notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/{id}/read', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::get('notifications/unread-count', [\App\Http\Controllers\NotificationController::class, 'unreadCount'])->name('notifications.unread-count');

    // Partner Activities (partner role only)
    Route::middleware(['role:partner'])->prefix('partner')->name('partner.')->group(function () {
        Route::resource('activities', \App\Http\Controllers\Partner\ActivityController::class);
        Route::post('activities/{activity}/upload-completion', [\App\Http\Controllers\Partner\ActivityController::class, 'uploadCompletionReport'])->name('activities.upload-completion');
        Route::get('activities/document/{document}/download', [\App\Http\Controllers\Partner\ActivityController::class, 'downloadDocument'])->name('activities.download-document');

        // Partner Profile (partner's own profile)
        Route::prefix('profile')->name('profile.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Partner\PartnerProfileController::class, 'show'])->name('show');
            Route::get('/edit', [\App\Http\Controllers\Partner\PartnerProfileController::class, 'edit'])->name('edit');
            Route::put('/', [\App\Http\Controllers\Partner\PartnerProfileController::class, 'update'])->name('update');
            Route::get('/completion-status', [\App\Http\Controllers\Partner\PartnerProfileController::class, 'completionStatus'])->name('completion-status');
            Route::post('/upload-logo', [\App\Http\Controllers\Partner\PartnerProfileController::class, 'uploadLogo'])->name('upload-logo');
        });
    });
    Route::get('/partner/mou/request-renewal', fn () => redirect()->route('partner.dashboard')->with('info', 'MoU renewal will be available in a future release.'))
        ->middleware(['auth', 'check.suspension', 'role:partner'])
        ->name('mous.request-renewal');

    // Resource routes
    Route::resource('partners', \App\Http\Controllers\PartnerController::class);
    Route::resource('activities', \App\Http\Controllers\ActivityController::class);
    Route::resource('assessments', \App\Http\Controllers\AssessmentController::class);
    Route::resource('reports', \App\Http\Controllers\ReportController::class);
    Route::resource('security-alerts', \App\Http\Controllers\SecurityAlertController::class);

    // Additional routes
    Route::get('assessments/calendar', [\App\Http\Controllers\AssessmentController::class, 'calendar'])
        ->name('assessments.calendar');
    Route::get('reports/dashboard', [\App\Http\Controllers\ReportController::class, 'dashboard'])
        ->name('reports.dashboard');

    // System Administration Panel (super_admin only)
    Route::middleware(['role:super_admin'])->prefix('admin')->name('admin.')->group(function () {
        // Admin: view/edit partner profiles
        Route::prefix('partners')->name('partners.')->group(function () {
            Route::get('{partner}/profile', [\App\Http\Controllers\Partner\PartnerProfileController::class, 'show'])->name('profile.show');
            Route::get('{partner}/profile/edit', [\App\Http\Controllers\Partner\PartnerProfileController::class, 'edit'])->name('profile.edit');
            Route::put('{partner}/profile', [\App\Http\Controllers\Partner\PartnerProfileController::class, 'update'])->name('profile.update');
            Route::get('{partner}/profile/completion-status', [\App\Http\Controllers\Partner\PartnerProfileController::class, 'completionStatus'])->name('profile.completion-status');
            Route::post('{partner}/profile/upload-logo', [\App\Http\Controllers\Partner\PartnerProfileController::class, 'uploadLogo'])->name('profile.upload-logo');
        });

        Route::prefix('config')->name('config.')->group(function () {
            Route::resource('activity-types', \App\Http\Controllers\Admin\ActivityTypeController::class);
            Route::post('activity-types/{id}/toggle-active', [\App\Http\Controllers\Admin\ActivityTypeController::class, 'toggleActive'])->name('activity-types.toggle-active');

            Route::resource('assessment-types', \App\Http\Controllers\Admin\AssessmentTypeController::class);
            Route::post('assessment-types/{id}/toggle-active', [\App\Http\Controllers\Admin\AssessmentTypeController::class, 'toggleActive'])->name('assessment-types.toggle-active');

            Route::resource('sectors', \App\Http\Controllers\Admin\SectorController::class);
            Route::post('sectors/{id}/assign-cluster-lead', [\App\Http\Controllers\Admin\SectorController::class, 'assignClusterLead'])->name('sectors.assign-cluster-lead');
            Route::get('sectors/{id}/sub-sectors', [\App\Http\Controllers\Admin\SectorController::class, 'getSubSectors'])->name('sectors.sub-sectors');

            Route::resource('statuses', \App\Http\Controllers\Admin\StatusController::class);
            Route::post('statuses/{id}/update-transitions', [\App\Http\Controllers\Admin\StatusController::class, 'updateTransitions'])->name('statuses.update-transitions');

            Route::resource('document-types', \App\Http\Controllers\Admin\DocumentTypeController::class);

            Route::resource('calendar-configs', \App\Http\Controllers\Admin\CalendarConfigurationController::class);

            Route::resource('roles', \App\Http\Controllers\Admin\RoleController::class);
            Route::get('roles/{id}/permissions', [\App\Http\Controllers\Admin\RoleController::class, 'managePermissions'])->name('roles.manage-permissions');
            Route::put('roles/{id}/permissions', [\App\Http\Controllers\Admin\RoleController::class, 'updatePermissions'])->name('roles.update-permissions');

            Route::resource('permissions', \App\Http\Controllers\Admin\PermissionController::class)->only(['index', 'create', 'store']);
        });

        Route::prefix('logs')->name('logs.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\ActivityLogController::class, 'index'])->name('index');
            Route::get('/export', [\App\Http\Controllers\Admin\ActivityLogController::class, 'export'])->name('export');
            Route::get('/{id}', [\App\Http\Controllers\Admin\ActivityLogController::class, 'show'])->name('show');
        });
    });
});

require __DIR__.'/auth.php';
