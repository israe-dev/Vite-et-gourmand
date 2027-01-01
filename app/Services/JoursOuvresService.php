<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use DateTimeInterface;

// Jours ouvrés en France : ni samedi, ni dimanche, ni jour férié.
class JoursOuvresService
{
    private const FERIES_FIXES = ['01-01', '05-01', '05-08', '07-14', '08-15', '11-01', '11-11', '12-25'];

    // Nombre de jours après Pâques : lundi de Pâques, jeudi de l'Ascension, lundi de Pentecôte.
    private const FERIES_APRES_PAQUES = [1, 39, 50];

    // Le compte commence le lendemain de la date de départ.
    public function ajouter(DateTimeInterface $depart, int $nombre): CarbonImmutable
    {
        $jour = CarbonImmutable::instance($depart)->startOfDay();

        while ($nombre > 0) {
            $jour = $jour->addDay();

            if ($this->estOuvre($jour)) {
                $nombre--;
            }
        }

        return $jour;
    }

    public function estOuvre(CarbonImmutable $jour): bool
    {
        return ! $jour->isWeekend() && ! $this->estFerie($jour);
    }

    private function estFerie(CarbonImmutable $jour): bool
    {
        if (in_array($jour->format('m-d'), self::FERIES_FIXES, true)) {
            return true;
        }

        $paques = $this->paques($jour->year);

        foreach (self::FERIES_APRES_PAQUES as $ecart) {
            if ($paques->addDays($ecart)->isSameDay($jour)) {
                return true;
            }
        }

        return false;
    }

    // Calcul de Meeus. La fonction easter_date() de PHP demande une extension absente de l'image.
    private function paques(int $annee): CarbonImmutable
    {
        $a = $annee % 19;
        $b = intdiv($annee, 100);
        $c = $annee % 100;
        $d = (19 * $a + $b - intdiv($b, 4) - intdiv($b - intdiv($b + 8, 25) + 1, 3) + 15) % 30;
        $e = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $d - $c % 4) % 7;
        $f = $d + $e - 7 * intdiv($a + 11 * $d + 22 * $e, 451) + 114;

        return CarbonImmutable::create($annee, intdiv($f, 31), $f % 31 + 1);
    }
}
