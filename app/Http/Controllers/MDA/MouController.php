<?php

namespace App\Http\Controllers\MDA;

use App\Http\Controllers\Controller;
use App\Models\Mou;
use App\Models\Partner;
use Inertia\Inertia;
use Inertia\Response;

class MouController extends Controller
{
    public function index(): Response
    {
        $mdaId = auth()->user()?->organization_partner_id;
        $partnerIds = $mdaId ? Partner::where('assigned_line_ministry_id', $mdaId)->pluck('id')->toArray() : [];

        $mous = Mou::whereIn('partner_id', $partnerIds)->with('partner:id,name,acronym')->latest()->paginate(15);

        return Inertia::render('MDA/Mous/Index', ['mous' => $mous]);
    }

    public function show(Mou $mou): Response
    {
        $mou->load('partner:id,name,acronym');

        return Inertia::render('MDA/Mous/Show', ['mou' => $mou]);
    }
}
