<?php

namespace App\Http\Controllers\Employe;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employe\PhotoRequest;
use App\Repositories\Contrats\MenuRepositoryInterface;
use App\Services\CatalogueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// $id est le numéro du menu, $photo celui de la photo.
class PhotoController extends Controller
{
    public function __construct(private CatalogueService $catalogue, private MenuRepositoryInterface $menus) {}

    public function index(int $id): View
    {
        return view('equipe.photos.liste', ['menu' => $this->menus->trouver($id)]);
    }

    public function store(PhotoRequest $request, int $id): RedirectResponse
    {
        $this->catalogue->ajouterPhoto($id, $request->file('photo'), $request->validated('texte_alternatif'));

        return $this->retour($id, 'La photo est ajoutée.');
    }

    public function edit(int $id, int $photo): View
    {
        return view('equipe.photos.formulaire', ['menu' => $this->menus->trouver($id), 'photo' => $this->menus->trouverPhoto($id, $photo)]);
    }

    public function update(PhotoRequest $request, int $id, int $photo): RedirectResponse
    {
        $this->catalogue->modifierPhoto($this->menus->trouverPhoto($id, $photo), $request->file('photo'), $request->validated('texte_alternatif'));

        return $this->retour($id, 'La photo est modifiée.');
    }

    public function destroy(int $id, int $photo): RedirectResponse
    {
        $this->catalogue->supprimerPhoto($this->menus->trouverPhoto($id, $photo));

        return $this->retour($id, 'La photo est supprimée.');
    }

    public function avancer(int $id, int $photo): RedirectResponse
    {
        $this->catalogue->avancerPhoto($this->menus->trouverPhoto($id, $photo));

        return $this->retour($id, 'L\'ordre des photos est modifié.');
    }

    private function retour(int $id, string $message): RedirectResponse
    {
        return redirect()->route('employe.menus.photos', $id)->with('succes', $message);
    }
}
