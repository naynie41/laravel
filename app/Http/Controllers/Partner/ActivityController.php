<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityBeneficiary;
use App\Models\ActivityDocument;
use App\Models\ActivityDynamicData;
use App\Models\ActivityTypeField;
use App\Models\Lga;
use App\Models\Partner;
use App\Models\Sector;
use App\Models\State;
use App\Models\User;
use App\Notifications\ActivityCreatedNotification;
use App\Notifications\ActivityUpdatedNotification;
use App\Notifications\CollaboratorInvitedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ActivityController extends Controller
{
    protected function partnerId(): ?int
    {
        return auth()->user()?->organization_partner_id;
    }

    protected function canView(Activity $activity): bool
    {
        $user = auth()->user();
        if (!$user) return false;
        if ($activity->partner_id === $user->organization_partner_id) return true;
        return $activity->collaborators()->where('partner_id', $user->organization_partner_id)->exists();
    }

    protected function canEdit(Activity $activity): bool
    {
        $user = auth()->user();
        if (!$user) return false;
        return (int) $activity->created_by_user_id === (int) $user->id
            || (int) $activity->created_by === (int) $user->id;
    }

    public function index(Request $request): Response
    {
        $partnerId = $this->partnerId();
        if (!$partnerId) {
            abort(403, 'No partner organization linked to this user.');
        }

        $query = Activity::forPartner($partnerId)
            ->with(['sector:id,name,color', 'state:id,name', 'lgas:id,name,state_id', 'createdByUser:id,name', 'collaborators:id,name,acronym']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('title', 'ilike', "%{$s}%")
                    ->orWhere('activity_code', 'ilike', "%{$s}%");
            });
        }
        if ($request->filled('sector')) {
            $query->where('sector_id', $request->sector);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('lga')) {
            $query->whereHas('lgas', fn ($q) => $q->where('lgas.id', $request->lga));
        }
        if ($request->filled('date_from')) {
            $query->where('start_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->where('end_date', '<=', $request->date_to);
        }
        if ($request->filled('is_collaborative')) {
            if ($request->is_collaborative === 'true') {
                $query->where('is_collaborative', true);
            } else {
                $query->where('is_collaborative', false);
            }
        }

        $activities = $query->latest()->paginate(20)->withQueryString();

        $stats = [
            'total' => Activity::forPartner($partnerId)->count(),
            'ongoing' => Activity::forPartner($partnerId)->ongoing()->count(),
            'completed' => Activity::forPartner($partnerId)->completed()->count(),
            'total_budget' => Activity::forPartner($partnerId)->sum('total_budget'),
        ];

        $sectors = Sector::where('is_active', true)->select('id', 'name', 'color')->orderBy('name')->get();
        $mapActivities = Activity::forPartner($partnerId)
            ->with(['sector:id,name,color'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->latest()
            ->take(100)
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'title' => $a->title,
                'latitude' => (float) $a->latitude,
                'longitude' => (float) $a->longitude,
                'sector_name' => $a->sector->name ?? null,
                'sector_color' => $a->sector->color ?? '#6B7280',
                'status' => $a->status,
            ]);

        $activities->getCollection()->transform(function ($activity) {
            $activity->can_edit = $this->canEdit($activity);
            $activity->total_budget_naira = $activity->total_budget_naira ?? ('₦' . number_format(($activity->total_budget ?? 0) / 100, 2));
            return $activity;
        });

        return Inertia::render('Partner/Activities/Index', [
            'activities' => $activities,
            'stats' => $stats,
            'sectors' => $sectors,
            'mapActivities' => $mapActivities,
            'filters' => $request->only(['search', 'sector', 'status', 'lga', 'date_from', 'date_to', 'is_collaborative']),
        ]);
    }

    public function create(): Response
    {
        $partnerId = $this->partnerId();
        if (!$partnerId) {
            abort(403, 'No partner organization linked to this user.');
        }

        $sectors = Sector::where('is_active', true)->select('id', 'name', 'color')->orderBy('name')->get();
        $zamfara = State::where('code', 'ZF')->with(['lgas' => fn ($q) => $q->where('is_active', true)->select('id', 'state_id', 'name')])->first();
        $states = $zamfara ? collect([$zamfara]) : State::where('is_active', true)->with('lgas')->get();
        $partners = Cache::remember('partners_for_collaboration', 300, fn () =>
            Partner::where('status', 'active')->where('id', '!=', $partnerId)->select('id', 'name', 'acronym')->orderBy('name')->get()
        );
        $activityTypeFields = ActivityTypeField::orderBy('activity_type')->orderBy('display_order')->get()->groupBy('activity_type');

        return Inertia::render('Partner/Activities/Create', [
            'sectors' => $sectors,
            'states' => $states,
            'partners' => $partners,
            'activityTypeFields' => $activityTypeFields,
            'activityTypes' => [
                ['value' => 'emergency', 'label' => 'Emergency'],
                ['value' => 'recovery', 'label' => 'Recovery'],
                ['value' => 'development', 'label' => 'Development'],
                ['value' => 'capacity_building', 'label' => 'Capacity Building'],
            ],
            'fundingStatuses' => [
                ['value' => 'fully_funded', 'label' => 'Fully Funded'],
                ['value' => 'partially_funded', 'label' => 'Partially Funded'],
                ['value' => 'unfunded', 'label' => 'Unfunded'],
            ],
            'securityLevels' => [
                ['value' => 'low', 'label' => 'Low'],
                ['value' => 'medium', 'label' => 'Medium'],
                ['value' => 'high', 'label' => 'High'],
                ['value' => 'critical', 'label' => 'Critical'],
            ],
        ]);
    }

    public function store(Request $request)
    {
        $partnerId = $this->partnerId();
        if (!$partnerId) {
            return redirect()->back()->with('error', 'No partner organization linked to this user.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'sector_id' => ['required', 'exists:sectors,id'],
            'state_id' => ['required', 'exists:states,id'],
            'activity_type' => ['required', 'in:emergency,recovery,development,capacity_building'],
            'start_date' => ['required', 'date', 'before_or_equal:end_date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'in:planned,ongoing,completed,on_hold,cancelled'],
            'total_budget' => ['nullable', 'numeric', 'min:0'],
            'funding_status' => ['nullable', 'in:fully_funded,partially_funded,unfunded'],
            'security_level' => ['required', 'in:low,medium,high,critical'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'location_description' => ['nullable', 'string', 'max:1000'],
            'is_collaborative' => ['boolean'],
            'collaborator_ids' => ['nullable', 'array'],
            'collaborator_ids.*' => ['exists:partners,id'],
            'lga_ids' => ['nullable', 'array'],
            'lga_ids.*' => ['exists:lgas,id'],
            'activity_plan' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx'],
        ]);

        $validated['partner_id'] = $partnerId;
        $validated['created_by'] = auth()->id();
        $validated['created_by_user_id'] = auth()->id();
        $validated['total_budget'] = isset($validated['total_budget']) ? (int) round($validated['total_budget'] * 100) : null;
        $validated['is_collaborative'] = $request->boolean('is_collaborative');
        unset($validated['collaborator_ids'], $validated['activity_plan']);

        DB::beginTransaction();
        try {
            $activity = Activity::create($validated);

            if ($request->filled('lga_ids')) {
                $lgaIds = $request->lga_ids;
                $activity->lgas()->attach(array_fill_keys($lgaIds, ['target_beneficiaries' => 0, 'beneficiaries_reached' => 0]));
            }

            if ($request->has('beneficiaries') && is_array($request->beneficiaries)) {
                foreach ($request->beneficiaries as $b) {
                    ActivityBeneficiary::create([
                        'activity_id' => $activity->id,
                        'lga_id' => $b['lga_id'] ?? null,
                        'is_target' => $b['is_target'] ?? false,
                        'male_children_0_5' => (int) ($b['male_children_0_5'] ?? 0),
                        'female_children_0_5' => (int) ($b['female_children_0_5'] ?? 0),
                        'male_children_6_17' => (int) ($b['male_children_6_17'] ?? 0),
                        'female_children_6_17' => (int) ($b['female_children_6_17'] ?? 0),
                        'male_adults' => (int) ($b['male_adults'] ?? 0),
                        'female_adults' => (int) ($b['female_adults'] ?? 0),
                        'male_elderly' => (int) ($b['male_elderly'] ?? 0),
                        'female_elderly' => (int) ($b['female_elderly'] ?? 0),
                        'persons_with_disabilities' => (int) ($b['persons_with_disabilities'] ?? 0),
                        'pregnant_lactating_women' => (int) ($b['pregnant_lactating_women'] ?? 0),
                    ]);
                }
            }

            $dynamic = $request->get('dynamic_data', []);
            foreach ($dynamic as $name => $value) {
                if ($value !== null && $value !== '') {
                    ActivityDynamicData::create([
                        'activity_id' => $activity->id,
                        'field_name' => $name,
                        'field_value' => is_array($value) ? json_encode($value) : (string) $value,
                    ]);
                }
            }

            if ($request->boolean('is_collaborative') && $request->filled('collaborator_ids')) {
                $now = now();
                foreach ($request->collaborator_ids as $pid) {
                    $activity->collaborators()->attach($pid, ['invited_at' => $now]);
                }
                $myPartner = Partner::find($partnerId);
                foreach ($request->collaborator_ids as $pid) {
                    $users = User::where('organization_partner_id', $pid)->get();
                    foreach ($users as $u) {
                        $u->notify(new CollaboratorInvitedNotification($activity, $myPartner));
                        Log::info('CollaboratorInvitedNotification sent', ['user_id' => $u->id, 'activity_id' => $activity->id]);
                    }
                }
            }

            if ($request->hasFile('activity_plan')) {
                $path = $request->file('activity_plan')->store('private/activity-plans', 'local');
                $activity->update(['activity_plan_path' => $path]);
                ActivityDocument::create([
                    'activity_id' => $activity->id,
                    'document_type' => 'activity_plan',
                    'file_name' => $request->file('activity_plan')->getClientOriginalName(),
                    'file_path' => $path,
                    'file_size' => (int) ceil($request->file('activity_plan')->getSize() / 1024),
                    'uploaded_by' => auth()->id(),
                ]);
            }

            DB::commit();

            auth()->user()->notify(new ActivityCreatedNotification($activity));
            Cache::forget('dashboard_admin_stats');
            Cache::forget('dashboard_coordinator_stats');
            Cache::forget("dashboard_partner_stats_{$partnerId}");

            return redirect()->route('partner.activities.show', $activity->id)
                ->with('success', 'Activity created successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Activity store failed', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return redirect()->back()->withInput()->with('error', 'Failed to create activity: ' . $e->getMessage());
        }
    }

    public function show(Activity $activity): Response
    {
        if (!$this->canView($activity)) {
            abort(403);
        }

        $activity->load([
            'partner:id,name,acronym',
            'sector:id,name,color',
            'state:id,name',
            'lgas:id,name,state_id',
            'createdByUser:id,name',
            'collaborators:id,name,acronym',
            'activityDocuments',
            'dynamicData',
            'activityBeneficiaries',
        ]);

        $activity->can_edit = $this->canEdit($activity);
        $activity->total_budget_naira = $activity->total_budget_naira ?? ('₦' . number_format(($activity->total_budget ?? 0) / 100, 2));
        $activity->is_upcoming = $activity->is_upcoming ?? false;
        $activity->needs_completion_report = $activity->status === 'completed' && empty($activity->completion_report_path);

        return Inertia::render('Partner/Activities/Show', [
            'activity' => $activity,
        ]);
    }

    public function edit(Activity $activity): Response
    {
        if (!$this->canEdit($activity)) {
            abort(403);
        }

        $activity->load(['lgas:id,name,state_id', 'dynamicData', 'collaborators:id']);
        $partnerId = $this->partnerId();

        $sectors = Sector::where('is_active', true)->select('id', 'name', 'color')->orderBy('name')->get();
        $zamfara = State::where('code', 'ZF')->with(['lgas' => fn ($q) => $q->where('is_active', true)->select('id', 'state_id', 'name')])->first();
        $states = $zamfara ? collect([$zamfara]) : State::where('is_active', true)->with('lgas')->get();
        $partners = Partner::where('status', 'active')->where('id', '!=', $partnerId)->select('id', 'name', 'acronym')->orderBy('name')->get();
        $activityTypeFields = ActivityTypeField::orderBy('activity_type')->orderBy('display_order')->get()->groupBy('activity_type');

        return Inertia::render('Partner/Activities/Edit', [
            'activity' => $activity,
            'sectors' => $sectors,
            'states' => $states,
            'partners' => $partners,
            'activityTypeFields' => $activityTypeFields,
            'activityTypes' => [
                ['value' => 'emergency', 'label' => 'Emergency'],
                ['value' => 'recovery', 'label' => 'Recovery'],
                ['value' => 'development', 'label' => 'Development'],
                ['value' => 'capacity_building', 'label' => 'Capacity Building'],
            ],
            'fundingStatuses' => [
                ['value' => 'fully_funded', 'label' => 'Fully Funded'],
                ['value' => 'partially_funded', 'label' => 'Partially Funded'],
                ['value' => 'unfunded', 'label' => 'Unfunded'],
            ],
            'securityLevels' => [
                ['value' => 'low', 'label' => 'Low'],
                ['value' => 'medium', 'label' => 'Medium'],
                ['value' => 'high', 'label' => 'High'],
                ['value' => 'critical', 'label' => 'Critical'],
            ],
        ]);
    }

    public function update(Request $request, Activity $activity)
    {
        if (!$this->canEdit($activity)) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'sector_id' => ['required', 'exists:sectors,id'],
            'state_id' => ['required', 'exists:states,id'],
            'activity_type' => ['required', 'in:emergency,recovery,development,capacity_building'],
            'start_date' => ['required', 'date', 'before_or_equal:end_date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'in:planned,ongoing,completed,on_hold,cancelled'],
            'total_budget' => ['nullable', 'numeric', 'min:0'],
            'funding_status' => ['nullable', 'in:fully_funded,partially_funded,unfunded'],
            'security_level' => ['required', 'in:low,medium,high,critical'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'location_description' => ['nullable', 'string', 'max:1000'],
            'is_collaborative' => ['boolean'],
            'collaborator_ids' => ['nullable', 'array'],
            'collaborator_ids.*' => ['exists:partners,id'],
            'lga_ids' => ['nullable', 'array'],
            'lga_ids.*' => ['exists:lgas,id'],
            'activity_plan' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx'],
        ]);

        $validated['total_budget'] = isset($validated['total_budget']) ? (int) round($validated['total_budget'] * 100) : $activity->total_budget;
        $validated['is_collaborative'] = $request->boolean('is_collaborative');
        unset($validated['collaborator_ids'], $validated['activity_plan']);

        DB::beginTransaction();
        try {
            $activity->update($validated);

            if (array_key_exists('lga_ids', $request->all())) {
                $activity->lgas()->sync([]);
                if ($request->filled('lga_ids')) {
                    $activity->lgas()->attach(array_fill_keys($request->lga_ids, ['target_beneficiaries' => 0, 'beneficiaries_reached' => 0]));
                }
            }

            $dynamic = $request->get('dynamic_data', []);
            $activity->dynamicData()->delete();
            foreach ($dynamic as $name => $value) {
                if ($value !== null && $value !== '') {
                    ActivityDynamicData::create([
                        'activity_id' => $activity->id,
                        'field_name' => $name,
                        'field_value' => is_array($value) ? json_encode($value) : (string) $value,
                    ]);
                }
            }

            $newCollaboratorIds = $request->boolean('is_collaborative') && $request->filled('collaborator_ids')
                ? $request->collaborator_ids
                : [];
            $oldIds = $activity->collaborators()->pluck('partners.id')->toArray();
            $activity->collaborators()->sync(
                collect($newCollaboratorIds)->mapWithKeys(fn ($id) => [$id => ['invited_at' => now()]])->toArray()
            );
            $added = array_diff($newCollaboratorIds, $oldIds);
            if (!empty($added)) {
                $myPartner = Partner::find($this->partnerId());
                foreach ($added as $pid) {
                    $users = User::where('organization_partner_id', $pid)->get();
                    foreach ($users as $u) {
                        $u->notify(new CollaboratorInvitedNotification($activity, $myPartner));
                    }
                }
            }

            if ($request->hasFile('activity_plan')) {
                $path = $request->file('activity_plan')->store('private/activity-plans', 'local');
                $activity->update(['activity_plan_path' => $path]);
                ActivityDocument::create([
                    'activity_id' => $activity->id,
                    'document_type' => 'activity_plan',
                    'file_name' => $request->file('activity_plan')->getClientOriginalName(),
                    'file_path' => $path,
                    'file_size' => (int) ceil($request->file('activity_plan')->getSize() / 1024),
                    'uploaded_by' => auth()->id(),
                ]);
            }

            DB::commit();

            foreach ($activity->collaborators as $collab) {
                $users = User::where('organization_partner_id', $collab->id)->get();
                foreach ($users as $u) {
                    $u->notify(new ActivityUpdatedNotification($activity, 'Activity "' . $activity->title . '" was updated.'));
                }
            }

            Cache::forget('dashboard_admin_stats');
            Cache::forget('dashboard_coordinator_stats');
            Cache::forget("dashboard_partner_stats_{$activity->partner_id}");

            return redirect()->route('partner.activities.show', $activity->id)
                ->with('success', 'Activity updated successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Activity update failed', ['error' => $e->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Failed to update activity: ' . $e->getMessage());
        }
    }

    public function destroy(Activity $activity)
    {
        if (!$this->canEdit($activity)) {
            abort(403);
        }
        if ($activity->status !== 'planned') {
            return redirect()->back()->with('error', 'Only planned activities can be deleted.');
        }

        $activity->delete();
        Cache::forget('dashboard_admin_stats');
        Cache::forget('dashboard_coordinator_stats');
        Cache::forget("dashboard_partner_stats_{$activity->partner_id}");

        return redirect()->route('partner.activities.index')->with('success', 'Activity deleted successfully.');
    }

    public function uploadCompletionReport(Request $request, Activity $activity)
    {
        if (!$this->canEdit($activity)) {
            abort(403);
        }

        $request->validate([
            'completion_report' => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx'],
            'beneficiaries_file' => ['nullable', 'file', 'max:5120', 'mimes:csv,xlsx,xls'],
        ]);

        DB::beginTransaction();
        try {
            $reportPath = $request->file('completion_report')->store('private/completion-reports', 'local');
            $activity->update([
                'completion_report_path' => $reportPath,
                'status' => 'completed',
            ]);
            ActivityDocument::create([
                'activity_id' => $activity->id,
                'document_type' => 'completion_report',
                'file_name' => $request->file('completion_report')->getClientOriginalName(),
                'file_path' => $reportPath,
                'file_size' => (int) ceil($request->file('completion_report')->getSize() / 1024),
                'uploaded_by' => auth()->id(),
            ]);

            if ($request->hasFile('beneficiaries_file')) {
                $benPath = $request->file('beneficiaries_file')->store('private/beneficiaries-files', 'local');
                $activity->update(['beneficiaries_file_path' => $benPath]);
                ActivityDocument::create([
                    'activity_id' => $activity->id,
                    'document_type' => 'beneficiaries_list',
                    'file_name' => $request->file('beneficiaries_file')->getClientOriginalName(),
                    'file_path' => $benPath,
                    'file_size' => (int) ceil($request->file('beneficiaries_file')->getSize() / 1024),
                    'uploaded_by' => auth()->id(),
                ]);
            }

            DB::commit();
            Cache::forget('dashboard_admin_stats');
            Cache::forget("dashboard_partner_stats_{$activity->partner_id}");

            return redirect()->route('partner.activities.show', $activity->id)
                ->with('success', 'Completion report uploaded successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Upload failed: ' . $e->getMessage());
        }
    }

    public function downloadDocument(ActivityDocument $document)
    {
        $activity = $document->activity;
        if (!$this->canView($activity)) {
            abort(403);
        }

        if (!Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'File not found.');
        }

        return Storage::disk('local')->download(
            $document->file_path,
            $document->file_name,
            ['Content-Type' => 'application/octet-stream']
        );
    }
}
