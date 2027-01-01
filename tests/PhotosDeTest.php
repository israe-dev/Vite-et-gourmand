<?php

namespace Tests;

use Illuminate\Http\UploadedFile;

// Vrais fichiers : le contenu est lu comme pour un envoi réel. L'extension GD n'est pas nécessaire.
trait PhotosDeTest
{
    private const WEBP = 'UklGRiIAAABXRUJQVlA4IBYAAAAwAQCdASoBAAEADsD+JaQAA3AAAAAA';

    protected function jpeg(): UploadedFile
    {
        return new UploadedFile(public_path('images/menus/jardin-1.jpg'), 'plat.jpg', test: true);
    }

    protected function png(): UploadedFile
    {
        return new UploadedFile(public_path('images/logo/logo-vite-gourmand.png'), 'plat.png', test: true);
    }

    protected function webp(): UploadedFile
    {
        return $this->fichier(base64_decode(self::WEBP), 'plat.webp');
    }

    // $nom est le nom annoncé par le navigateur : il peut mentir sur le contenu.
    protected function fichier(string $contenu, string $nom): UploadedFile
    {
        $chemin = tempnam(sys_get_temp_dir(), 'vg-test');
        file_put_contents($chemin, $contenu);
        $this->beforeApplicationDestroyed(fn () => @unlink($chemin));

        return new UploadedFile($chemin, $nom, test: true);
    }
}
