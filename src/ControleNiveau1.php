<?php
declare(strict_types=1);

namespace Bungalows;

final class ControleNiveau1
{
    /**
     * @param array{arrivee: string, depart: string, adultes: int} $demande
     * @return list<string>
     */
    public static function valider(array $demande, string $jour): array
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
        if ((int) $demande['adultes'] < 1) {
            $erreurs[] = 'Le séjour doit comprendre au moins un adulte.';
        }

        return $erreurs;
    }
}
