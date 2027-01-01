<?php

namespace App\Repositories;

use App\Models\Avis;
use App\Models\Commande;
use Illuminate\Database\Eloquent\Collection;

class AvisRepository
{
    public function derniersValides(int $nombre): Collection
    {
        return Avis::with('commande.utilisateur')
            ->where('statut', 'valide')
            ->latest()
            ->limit($nombre)
            ->get();
    }

    // Le statut « en_attente » est donné par la base : un employé doit valider l'avis.
    public function creer(Commande $commande, int $note, string $commentaire): void
    {
        $avis = new Avis;
        $avis->commande()->associate($commande);
        $avis->note = $note;
        $avis->commentaire = $commentaire;
        $avis->save();
    }
}
