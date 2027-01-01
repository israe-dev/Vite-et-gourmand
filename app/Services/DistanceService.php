<?php

namespace App\Services;

use App\Exceptions\CommandeImpossible;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

// Distance par la route entre l'atelier et une adresse, donnée par le service public de l'IGN.
class DistanceService
{
    private const ADRESSE_IGN = 'https://data.geopf.fr';

    // Bordeaux est reconnu par son code de commune : un code postal peut couvrir plusieurs communes.
    private const COMMUNE_BORDEAUX = '33063';

    // En dessous, l'IGN propose une autre rue que celle demandée (essais : 0,69 au plus pour une rue inventée).
    private const SCORE_MINIMUM = 0.75;

    private const DELAI_EN_SECONDES = 5;

    public function depuisAtelier(string $adresse, string $codePostal, string $ville): float
    {
        $recherche = "{$adresse} {$codePostal} {$ville}";
        // Clé hachée avec le secret du site : l'adresse n'est pas lisible dans la table cache.
        $cle = 'distance:'.hash_hmac('sha256', Str::lower($recherche), config('app.key'));

        // Si le calcul échoue, l'exception sort d'ici et rien n'est gardé en cache.
        return (float) Cache::remember($cle, now()->addHour(), fn () => $this->calculer($recherche));
    }

    private function calculer(string $recherche): float
    {
        $lieu = $this->chercherLieu($recherche);

        if ($lieu['properties']['citycode'] === self::COMMUNE_BORDEAUX) {
            return 0.0;
        }

        [$longitude, $latitude] = $lieu['geometry']['coordinates'];

        $trajet = $this->appeler('/navigation/itineraire', [
            'resource' => 'bdtopo-osrm',
            'profile' => 'car',
            'optimization' => 'fastest',
            'start' => config('atelier.longitude').','.config('atelier.latitude'),
            'end' => "{$longitude},{$latitude}",
            'distanceUnit' => 'kilometer',
            'getSteps' => 'false',
        ], 'distance');

        return round((float) $trajet['distance'], 2);
    }

    private function chercherLieu(string $recherche): array
    {
        $reponse = $this->appeler('/geocodage/search', ['q' => $recherche, 'index' => 'address', 'limit' => 1], 'features');
        $lieu = $reponse['features'][0] ?? null;

        // « municipality » : la ville est trouvée, mais pas la rue.
        if ($lieu === null
            || $lieu['properties']['score'] < self::SCORE_MINIMUM
            || $lieu['properties']['type'] === 'municipality') {
            throw new CommandeImpossible('Cette adresse de livraison est introuvable. Vérifiez le numéro, la rue, le code postal et la ville.');
        }

        return $lieu;
    }

    private function appeler(string $chemin, array $parametres, string $cleAttendue): array
    {
        try {
            $reponse = Http::timeout(self::DELAI_EN_SECONDES)->get(self::ADRESSE_IGN.$chemin, $parametres)->throw()->json();
        } catch (Throwable $erreur) {
            // Le message d'origine contient l'adresse du client : on garde seulement le type d'erreur.
            Log::error('Service de l\'IGN indisponible', ['chemin' => $chemin, 'erreur' => $erreur::class]);
            $reponse = null;
        }

        if (! isset($reponse[$cleAttendue])) {
            throw new CommandeImpossible('Le calcul de la livraison est indisponible pour le moment. Votre saisie est conservée : réessayez dans quelques minutes.');
        }

        return $reponse;
    }
}
