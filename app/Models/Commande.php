<?php

namespace App\Models;

use App\Enums\ModeContact;
use App\Enums\StatutCommande;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Commande extends Model
{
    protected $table = 'commandes';

    // Ce que le client peut choisir. Menu, statut et prix sont fixés par le serveur.
    protected $fillable = [
        'nombre_personnes',
        'date_prestation',
        'heure_livraison',
        'adresse_livraison',
        'code_postal_livraison',
        'ville_livraison',
    ];

    protected $casts = [
        'statut' => StatutCommande::class,
        'date_prestation' => 'date',
        'mode_contact_annulation' => ModeContact::class,
    ];

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class);
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function historique(): HasMany
    {
        return $this->hasMany(HistoriqueStatut::class)->orderBy('created_at')->orderBy('id');
    }

    public function avis(): HasOne
    {
        return $this->hasOne(Avis::class);
    }

    public function pret(): HasOne
    {
        return $this->hasOne(PretMateriel::class);
    }

    public function statutSuivant(): ?StatutCommande
    {
        return $this->statut->suivant($this->pret !== null);
    }

    // Un seul prêt, enregistré avant la fin de la commande.
    public function peutRecevoirUnPret(): bool
    {
        return $this->pret === null && ! in_array($this->statut, [StatutCommande::Terminee, StatutCommande::Annulee], true);
    }

    // Tant que l'équipe n'a pas accepté la commande, le client peut la changer.
    public function modifiable(): bool
    {
        return $this->statut === StatutCommande::EnAttente;
    }

    public function heure(): string
    {
        return substr($this->heure_livraison, 0, 5);
    }
}
