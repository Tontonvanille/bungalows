<?php
declare(strict_types=1);

namespace Bungalows\Models;

use Bungalows\Dates;

final class ControleNiveau1
{
    /**
     * @param array{arrivee: string, depart: string, adultes: int, enfants: int} $demande
     * @return list<string>
     */
    public static function valider(array $demande, string $jour, ?int $capacite = null): array
    {
        $arrivee = Dates::lire((string) $demande['arrivee']);
        $depart = Dates::lire((string) $demande['depart']);
        $dateDuJour = Dates::lire($jour);
        $erreurs = [];

        if ($arrivee === null) {
            $erreurs[] = "La date d'arrivée doit être une vraie date au format AAAA-MM-JJ.";
        }
        if ($depart === null) {
            $erreurs[] = 'La date de départ doit être une vraie date au format AAAA-MM-JJ.';
        }
        if ($dateDuJour === null) {
            $erreurs[] = 'La date du jour (simulation) doit être une vraie date au format AAAA-MM-JJ.';
        }
        if ($erreurs !== []) {
            return $erreurs;
        }

        if ((string) $demande['arrivee'] < $jour) {
            $erreurs[] = "L'arrivée ne peut pas être dans le passé.";
        }
        if ((string) $demande['depart'] <= (string) $demande['arrivee']) {
            $erreurs[] = "Le départ doit être strictement après l'arrivée.";
        } elseif (Dates::ecartJours((string) $demande['arrivee'], (string) $demande['depart']) > 30) {
            $erreurs[] = 'Un séjour ne peut pas dépasser 30 nuits.';
        }
        $adultes = (int) $demande['adultes'];
        $enfants = (int) $demande['enfants'];
        if ($adultes < 1) {
            $erreurs[] = 'Le séjour doit comprendre au moins un adulte.';
        }
        if ($enfants < 0) {
            $erreurs[] = "Le nombre d'enfants ne peut pas être négatif.";
        } elseif ($capacite !== null && $adultes >= 0) {
            $placesEnfants = intdiv($enfants, 2) + $enfants % 2;
            if ($adultes > $capacite || $placesEnfants > $capacite - $adultes) {
                $erreurs[] = 'La capacité du bungalow est dépassée.';
            }
        }

        return $erreurs;
    }

    /**
     * @param array{arrivee: string, depart: string} $demande
     */
    public static function datesValides(array $demande, string $jour): bool
    {
        return Dates::lire($demande['arrivee']) !== null
            && Dates::lire($demande['depart']) !== null
            && Dates::lire($jour) !== null;
    }
}
