<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StatistiquesRequest;
use App\Services\StatistiqueService;
use Illuminate\View\View;

class StatistiqueController extends Controller
{
    public function __construct(private StatistiqueService $statistiques) {}

    // Page complète : fonctionne aussi sans JavaScript.
    public function index(StatistiquesRequest $request): View
    {
        return view('administration.statistiques', [
            'resultat' => $this->statistiques->parMenu($request->validated()),
            'filtres' => $request->validated(),
        ]);
    }

    // Seulement le tableau : demandé par public/js/statistiques.js.
    public function filtrer(StatistiquesRequest $request): View
    {
        return view('administration.tableau', ['resultat' => $this->statistiques->parMenu($request->validated())]);
    }
}
