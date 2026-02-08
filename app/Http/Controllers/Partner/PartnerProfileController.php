<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class PartnerProfileController extends Controller
{
    public function show(Partner $partner): Response
    {
        $partner->load(['assignedLineMinistry:id,name,acronym']);

        return Inertia::render('Partner/Profile/Show', ['partner' => $partner]);
    }

    public function edit(Partner $partner): Response
    {
        return Inertia::render('Partner/Profile/Edit', ['partner' => $partner]);
    }

    public function update(Request $request, Partner $partner): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'acronym' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
        ]);

        $partner->update($validated);

        return back()->with('success', 'Profile updated successfully.');
    }

    public function completionStatus(Partner $partner): Response
    {
        return Inertia::render('Partner/Profile/CompletionStatus', ['partner' => $partner]);
    }

    public function uploadLogo(Request $request, Partner $partner): RedirectResponse
    {
        $request->validate([
            'logo' => ['required', 'image', 'max:2048'],
        ]);

        if ($partner->logo_path) {
            Storage::disk('public')->delete($partner->logo_path);
        }

        $path = $request->file('logo')->store('partner-logos', 'public');
        $partner->update(['logo_path' => $path]);

        return back()->with('success', 'Logo uploaded successfully.');
    }
}
