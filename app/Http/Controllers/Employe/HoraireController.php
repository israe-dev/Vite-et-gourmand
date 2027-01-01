<?php

namespace App\Http\Controllers\Employe;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employe\HorairesRequest;
use App\Repositories\HoraireRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HoraireController extends Controller
{
    public function __construct(private HoraireRepository $horaires) {}

    public function edit(): View
    {
        return view('equipe.horaires', ['semaine' => $this->horaires->tous()]);
    }

    public function update(HorairesRequest $request): RedirectResponse
    {
        $this->horaires->enregistrer($request->jours());

        return redirect()->route('employe.horaires')->with('succes', 'Les horaires sont modifiés, aussi dans le pied de page.');
    }
}
