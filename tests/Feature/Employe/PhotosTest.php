<?php

namespace Tests\Feature\Employe;

use App\Models\ImageMenu;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\ComptesDeTest;
use Tests\PhotosDeTest;
use Tests\TestCase;

// Menu 4 : photos 5 (ordre 1) et 6 (ordre 2), placées dans public/images.
class PhotosTest extends TestCase
{
    use ComptesDeTest;
    use PhotosDeTest;

    protected function setUp(): void
    {
        parent::setUp();
        // Dossier temporaire : aucune photo de test dans le vrai volume.
        Storage::fake('public');
        $this->actingAs($this->employe());
    }

    private function ajouter(?UploadedFile $photo, string $texte = 'Un plat de test')
    {
        return $this->post('/espace-employe/menus/4/photos', ['photo' => $photo, 'texte_alternatif' => $texte]);
    }

    private function fichiers(): array
    {
        return Storage::disk('public')->allFiles();
    }

    private function ordres(): array
    {
        return ImageMenu::where('menu_id', 4)->orderBy('ordre')->pluck('ordre', 'id')->all();
    }

    #[TestWith(['jpeg', 'jpg'])]
    #[TestWith(['png', 'png'])]
    #[TestWith(['webp', 'webp'])]
    public function test_les_trois_formats_sont_acceptes_et_renommes(string $format, string $extension): void
    {
        $this->ajouter($this->{$format}())->assertSessionHasNoErrors()->assertRedirect('/espace-employe/menus/4/photos');

        $photo = ImageMenu::latest('id')->first();
        $this->assertSame([4, 3, 'Un plat de test'], [$photo->menu_id, $photo->ordre, $photo->texte_alternatif]);
        $this->assertMatchesRegularExpression("#^storage/menus/\\w{40}\\.{$extension}$#", $photo->chemin);
        $this->assertSame([str_replace('storage/', '', $photo->chemin)], $this->fichiers());
        $this->get('/menus/4')->assertSee($photo->chemin)->assertSee('alt="Un plat de test"', false);
    }

    public function test_un_faux_fichier_image_est_refuse(): void
    {
        $this->ajouter($this->fichier('<?php echo "pirate";', 'photo.jpg'))->assertSessionHasErrors('photo');
        $this->ajouter($this->fichier('<svg xmlns="http://www.w3.org/2000/svg"/>', 'photo.png'))->assertSessionHasErrors('photo');
        // Début d'un vrai JPEG, mais sans image lisible derrière.
        $this->ajouter($this->fichier("\xFF\xD8\xFF\xE0\x00\x10JFIF\x00", 'photo.jpg'))->assertSessionHasErrors('photo');

        $this->assertSame([], $this->fichiers());
        $this->assertCount(2, $this->ordres());
    }

    // Une vraie image, mais d'un format non prévu, avec un nom en .jpg.
    public function test_une_image_gif_renommee_en_jpg_est_refusee(): void
    {
        $gif = $this->fichier(base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'), 'photo.jpg');

        $this->ajouter($gif)->assertSessionHasErrors(['photo' => 'La photo doit être un fichier JPEG, PNG ou WebP.']);
        $this->assertSame([], $this->fichiers());
    }

    public function test_un_fichier_de_plus_de_2_mo_est_refuse(): void
    {
        $lourd = $this->fichier(str_pad(file_get_contents(public_path('images/menus/jardin-1.jpg')), 2 * 1024 * 1024 + 1, "\0"), 'lourd.jpg');

        $this->ajouter($lourd)->assertSessionHasErrors(['photo' => 'Le fichier doit peser 2 Mo au maximum.']);
        $this->assertSame([], $this->fichiers());
    }

    public function test_le_texte_alternatif_et_le_fichier_sont_obligatoires(): void
    {
        $this->ajouter($this->jpeg(), '')->assertSessionHasErrors('texte_alternatif');
        $this->ajouter(null)->assertSessionHasErrors('photo');

        $this->assertSame([], $this->fichiers());
    }

    public function test_on_peut_corriger_seulement_le_texte(): void
    {
        $this->put('/espace-employe/menus/4/photos/5', ['texte_alternatif' => 'Nouveau texte'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('images_menu', ['id' => 5, 'texte_alternatif' => 'Nouveau texte', 'chemin' => 'images/menus/terroir-1.jpg']);
        $this->put('/espace-employe/menus/4/photos/5', ['texte_alternatif' => ''])->assertSessionHasErrors('texte_alternatif');
    }

    public function test_remplacer_une_photo_ajoutee_efface_l_ancien_fichier(): void
    {
        $this->ajouter($this->jpeg());
        $photo = ImageMenu::latest('id')->first();

        $this->put("/espace-employe/menus/4/photos/{$photo->id}", ['photo' => $this->png(), 'texte_alternatif' => 'Logo']);

        $nouveau = $photo->fresh()->chemin;
        $this->assertNotSame($photo->chemin, $nouveau);
        $this->assertSame([str_replace('storage/', '', $nouveau)], $this->fichiers());

        $this->delete("/espace-employe/menus/4/photos/{$photo->id}")->assertSessionHas('succes');
        $this->assertSame([], $this->fichiers());
    }

    public function test_une_photo_de_depart_quitte_le_menu_mais_son_fichier_reste(): void
    {
        $this->delete('/espace-employe/menus/4/photos/5')->assertSessionHas('succes');

        $this->assertDatabaseMissing('images_menu', ['id' => 5]);
        $this->assertFileExists(public_path('images/menus/terroir-1.jpg'));
    }

    public function test_l_ordre_reste_unique_apres_un_deplacement_et_une_suppression(): void
    {
        $this->post('/espace-employe/menus/4/photos/6/avancer');
        $this->assertSame([6 => 1, 5 => 2], $this->ordres());

        // La première photo ne peut pas avancer davantage.
        $this->post('/espace-employe/menus/4/photos/6/avancer');
        $this->assertSame([6 => 1, 5 => 2], $this->ordres());

        $this->delete('/espace-employe/menus/4/photos/6');
        $this->ajouter($this->jpeg());
        $this->assertSame([2, 3], array_values($this->ordres()));
    }

    public function test_une_photo_est_cherchee_dans_son_menu(): void
    {
        $this->delete('/espace-employe/menus/1/photos/5')->assertNotFound();
        $this->assertDatabaseHas('images_menu', ['id' => 5]);
    }
}
