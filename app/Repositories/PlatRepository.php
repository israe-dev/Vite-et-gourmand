<?php

namespace App\Repositories;

use App\Models\Allergene;
use App\Models\Plat;
use Illuminate\Database\Eloquent\Collection;

class PlatRepository
{
    public function tous(): Collection
    {
        return Plat::with('allergenes')->withCount('menus')->orderBy('type')->orderBy('nom')->get();
    }

    public function allergenes(): Collection
    {
        return Allergene::orderBy('libelle')->get();
    }

    public function trouver(int $id): Plat
    {
        return Plat::with('allergenes')->findOrFail($id);
    }

    public function verrouiller(int $id): Plat
    {
        return Plat::lockForUpdate()->findOrFail($id);
    }

    public function creer(array $donnees, array $allergenes): Plat
    {
        $plat = Plat::create($donnees);
        $plat->allergenes()->sync($allergenes);

        return $plat;
    }

    public function modifier(Plat $plat, array $donnees, array $allergenes): void
    {
        $plat->update($donnees);
        $plat->allergenes()->sync($allergenes);
    }

    public function utilise(Plat $plat): bool
    {
        return $plat->menus()->exists();
    }

    public function changerActif(Plat $plat, bool $actif): void
    {
        $plat->forceFill(['actif' => $actif])->save();
    }

    public function supprimer(Plat $plat): void
    {
        $plat->delete();
    }
}
