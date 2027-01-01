<?php

namespace App\Http\Controllers;

use App\Repositories\AvisRepository;
use App\Repositories\Contrats\MenuRepositoryInterface;
use Illuminate\View\View;

class AccueilController extends Controller
{
    public function __invoke(MenuRepositoryInterface $menus, AvisRepository $avis): View
    {
        return view('accueil', [
            'menus' => $menus->pourAccueil(3),
            'avis' => $avis->derniersValides(6),
        ]);
    }
}
