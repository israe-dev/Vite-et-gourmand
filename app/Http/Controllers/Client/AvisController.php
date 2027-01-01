<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\AvisRequest;
use App\Models\Commande;
use App\Repositories\AvisRepository;
use Illuminate\Http\RedirectResponse;

class AvisController extends Controller
{
    public function store(AvisRequest $request, Commande $commande, AvisRepository $avis): RedirectResponse
    {
        $avis->creer($commande, (int) $request->validated('note'), $request->validated('commentaire'));

        return redirect()->route('commandes.detail', $commande->id)
            ->with('succes', 'Merci pour votre avis. Il sera publié après validation par notre équipe.');
    }
}
