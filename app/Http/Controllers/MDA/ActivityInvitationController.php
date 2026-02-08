<?php

namespace App\Http\Controllers\MDA;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ActivityInvitationController extends Controller
{
    public function accept(Request $request, int $id): RedirectResponse
    {
        $invitation = \App\Models\ActivityInvitation::findOrFail($id);
        $invitation->update(['status' => 'accepted', 'responded_at' => now()]);

        return back()->with('success', 'Invitation accepted.');
    }

    public function decline(Request $request, int $id): RedirectResponse
    {
        $invitation = \App\Models\ActivityInvitation::findOrFail($id);
        $invitation->update(['status' => 'declined', 'responded_at' => now()]);

        return back()->with('success', 'Invitation declined.');
    }
}
