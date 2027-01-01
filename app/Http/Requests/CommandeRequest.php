<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ReglesLivraison;
use App\Models\Menu;
use App\Repositories\Contrats\MenuRepositoryInterface;
use Illuminate\Foundation\Http\FormRequest;

// Récapitulatif et enregistrement d'une nouvelle commande.
class CommandeRequest extends FormRequest
{
    use ReglesLivraison;

    private ?Menu $menu = null;

    public function rules(): array
    {
        return [...$this->reglesPrix($this->menu()), ...$this->reglesDate($this->menu())];
    }

    public function messages(): array
    {
        return $this->messageDate($this->menu());
    }

    // Le menu vient de l'adresse de la page. Un menu désactivé donne une page 404.
    public function menu(): Menu
    {
        return $this->menu ??= app(MenuRepositoryInterface::class)->trouverActif((int) $this->route('id'));
    }

    // Le récapitulatif n'a pas d'adresse à lui : une erreur ramène toujours au formulaire.
    protected function getRedirectUrl(): string
    {
        return route('commande.creer', $this->route('id'));
    }
}
