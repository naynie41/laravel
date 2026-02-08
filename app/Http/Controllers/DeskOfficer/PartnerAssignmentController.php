<?php

namespace App\Http\Controllers\DeskOfficer;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Models\PartnerLineMinistryAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PartnerAssignmentController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorizeDeskOfficer();
        $tab = $request->get('tab', 'unassigned');
        $mdas = Partner::MDAs()->get(['id', 'name', 'acronym']);

        $baseQuery = Partner::where('type', '!=', 'MDA')->with(['assignedLineMinistry:id,name,acronym']);

        if ($tab === 'unassigned') {
            $baseQuery->unassigned();
        } elseif ($tab === 'assigned') {
            $baseQuery->whereNotNull('assigned_line_ministry_id');
        }

        if ($request->filled('type')) {
            $baseQuery->where('type', $request->type);
        }
        if ($request->filled('search')) {
            $baseQuery->where('name', 'ilike', '%' . $request->search . '%');
        }

        $partners = $baseQuery->orderBy('name')->paginate(15)->withQueryString();

        $partnerForAssign = null;
        if ($request->filled('assign')) {
            $assignId = (int) $request->assign;
            $partnerForAssign = Partner::where('type', '!=', 'MDA')->find($assignId);
            if ($partnerForAssign) {
                $partnerForAssign = ['id' => $partnerForAssign->id, 'name' => $partnerForAssign->name];
            }
        }

        return Inertia::render('DeskOfficer/Partners/Index', [
            'partners' => $partners,
            'mdas' => $mdas,
            'tab' => $tab,
            'filters' => $request->only(['type', 'search']),
            'partnerForAssign' => $partnerForAssign,
        ]);
    }

    public function assignToMDA(Request $request, int $partnerId): RedirectResponse
    {
        $this->authorizeDeskOfficer();
        $request->validate([
            'line_ministry_id' => 'required|exists:partners,id',
            'assignment_reason' => 'required|string|min:10',
            'notes' => 'nullable|string|max:1000',
        ]);

        $partner = Partner::findOrFail($partnerId);
        $mda = Partner::findOrFail($request->line_ministry_id);
        if ($mda->type !== 'MDA') {
            return back()->with('error', 'Selected organization is not an MDA.');
        }
        if ($partner->assigned_line_ministry_id == $mda->id) {
            return back()->with('info', 'Partner is already assigned to this MDA.');
        }

        DB::transaction(function () use ($request, $partner, $mda) {
            $current = PartnerLineMinistryAssignment::where('partner_id', $partner->id)->where('is_active', true)->first();
            if ($current) {
                $current->unassign($request->user()->id, 'Reassigned to ' . $mda->name);
            }
            PartnerLineMinistryAssignment::create([
                'partner_id' => $partner->id,
                'line_ministry_id' => $mda->id,
                'assigned_by' => $request->user()->id,
                'assigned_at' => now(),
                'is_active' => true,
                'assignment_reason' => $request->assignment_reason,
                'notes' => $request->notes,
            ]);
            $partner->update(['assigned_line_ministry_id' => $mda->id]);
        });

        try {
            $partner->primaryUser?->notify(new \App\Notifications\PartnerAssignedToMdaNotification($partner, $mda));
        } catch (\Throwable $e) {
            // ignore
        }

        return back()->with('success', 'Partner assigned to ' . $mda->name . '.');
    }

    public function unassignFromMDA(Request $request, int $partnerId): RedirectResponse
    {
        $this->authorizeDeskOfficer();
        $request->validate(['unassignment_reason' => 'required|string|min:10']);

        $partner = Partner::findOrFail($partnerId);
        $assignment = PartnerLineMinistryAssignment::where('partner_id', $partner->id)->where('is_active', true)->first();
        if (!$assignment) {
            return back()->with('error', 'No active assignment found.');
        }

        $mda = $assignment->lineMinistry;
        $assignment->unassign($request->user()->id, $request->unassignment_reason);
        $partner->update(['assigned_line_ministry_id' => null]);

        return back()->with('success', 'Partner unassigned from MDA.');
    }

    public function reassign(Request $request, int $partnerId): RedirectResponse
    {
        $this->authorizeDeskOfficer();
        $request->validate([
            'line_ministry_id' => 'required|exists:partners,id',
            'assignment_reason' => 'required|string|min:10',
            'notes' => 'nullable|string|max:1000',
        ]);

        $partner = Partner::findOrFail($partnerId);
        $newMda = Partner::findOrFail($request->line_ministry_id);
        if ($newMda->type !== 'MDA') {
            return back()->with('error', 'Selected organization is not an MDA.');
        }

        $assignment = PartnerLineMinistryAssignment::where('partner_id', $partner->id)->where('is_active', true)->first();
        if (!$assignment) {
            return $this->assignToMDA($request, $partnerId);
        }

        $this->assignToMDA($request, $partnerId);
        return back()->with('success', 'Partner reassigned to ' . $newMda->name . '.');
    }

    public function bulkAssign(Request $request): RedirectResponse
    {
        $this->authorizeDeskOfficer();
        $request->validate([
            'partner_ids' => 'required|array',
            'partner_ids.*' => 'integer|exists:partners,id',
            'line_ministry_id' => 'required|exists:partners,id',
            'assignment_reason' => 'required|string|min:10',
        ]);

        $mda = Partner::findOrFail($request->line_ministry_id);
        if ($mda->type !== 'MDA') {
            return back()->with('error', 'Selected organization is not an MDA.');
        }

        $success = 0;
        $fail = 0;
        foreach ($request->partner_ids as $pid) {
            $partner = Partner::find($pid);
            if (!$partner || $partner->type === 'MDA') {
                $fail++;
                continue;
            }
            try {
                $req = new Request([
                    'line_ministry_id' => $mda->id,
                    'assignment_reason' => $request->assignment_reason,
                    'notes' => $request->notes,
                ]);
                $req->setUserResolver(fn () => $request->user());
                $this->assignToMDA($req, $partner->id);
                $success++;
            } catch (\Throwable $e) {
                $fail++;
            }
        }

        $msg = $success . ' partner(s) assigned to ' . $mda->name . '.';
        if ($fail > 0) {
            $msg .= ' ' . $fail . ' skipped.';
        }
        return back()->with('success', $msg);
    }

    private function authorizeDeskOfficer(): void
    {
        if (request()->user()?->role !== 'desk_officer') {
            abort(403, 'Unauthorized.');
        }
    }
}
