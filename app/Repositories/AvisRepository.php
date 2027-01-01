<?php

namespace App\Repositories;

use App\Models\Avis;
use App\Models\Commande;
use App\Models\Utilisateur;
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

    public function enAttente(): Collection
    {
        return Avis::with(['commande.utilisateur', 'commande.menu'])->where('statut', 'en_attente')->oldest()->get();
    }

    // Une seule requête : si deux employés cliquent en même temps, seule la première décision compte.
    public function moderer(int $id, string $statut, Utilisateur $auteur): bool
    {
        return Avis::whereKey($id)->where('statut', 'en_attente')->update([
            'statut' => $statut,
            'modere_par' => $auteur->id,
            'modere_le' => now(),
        ]) === 1;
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
