<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ReglesLivraison;
use App\Repositories\Contrats\MenuRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

// Prix affiché en direct, avant que la date soit choisie.
class PrixRequest extends FormRequest
{
    use ReglesLivraison;

    public function rules(MenuRepositoryInterface $menus): array
    {
        $menu = $this->route('commande')?->menu ?? $menus->trouverActif((int) $this->route('id'));

        return $this->reglesPrix($menu);
    }
}
