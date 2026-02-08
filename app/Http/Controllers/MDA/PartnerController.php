<?php

namespace App\Http\Controllers\MDA;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PartnerController extends Controller
{
    public function index(Request $request): Response
    {
        $mdaId = auth()->user()?->organization_partner_id;
        if (!$mdaId) {
            return Inertia::render('MDA/Partners/Index', ['partners' => collect(), 'filters' => []]);
        }

        $query = Partner::where('assigned_line_ministry_id', $mdaId)->with(['assignedLineMinistry:id,name,acronym']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'ilike', "%{$s}%")->orWhere('acronym', 'ilike', "%{$s}%");
            });
        }

        $partners = $query->orderBy('name')->paginate(15)->withQueryString();

        return Inertia::render('MDA/Partners/Index', [
            'partners' => $partners,
            'filters' => $request->only(['search']),
        ]);
    }

    public function show(Partner $partner): Response
    {
        $partner->load(['assignedLineMinistry:id,name,acronym', 'activities']);

        return Inertia::render('MDA/Partners/Show', ['partner' => $partner]);
    }
}
