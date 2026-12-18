<?php
declare(strict_types=1);

namespace Bungalows\Models;

use Bungalows\Dates;
use PDO;

final class Tarification
{
    public static function saison(string $date): string
    {
        $moisJour = substr($date, 5, 5);

        if (
            ($moisJour >= '07-15' && $moisJour <= '09-15')
            || ($moisJour >= '12-15')
            || ($moisJour >= '01-01' && $moisJour <= '01-05')
        ) {
            return 'haute';
        }

        if (
            ($moisJour >= '05-01' && $moisJour <= '07-14')
            || ($moisJour >= '09-16' && $moisJour <= '11-30')
        ) {
            return 'moyenne';
        }

        return 'basse';
    }

    public static function coefficientSaison(string $date): int
    {
        return match (self::saison($date)) {
            'haute' => 150,
            'moyenne' => 120,
            default => 100,
        };
    }

    public static function prixNuit(int $base, string $date): int
    {
        $saison = self::coefficientSaison($date);
        $weekEnd = in_array((int) Dates::lire($date)->format('N'), [5, 6], true) ? 120 : 100;

        $valeur = $base * $saison * $weekEnd;
        return intdiv($valeur + 5000, 10000);
    }

    public static function dureeMinimale(string $arrivee, string $depart): int
    {
        $nuits = Dates::nuits($arrivee, $depart);

        foreach ($nuits as $nuit) {
            $moisJour = substr($nuit, 5, 5);
            if (($moisJour >= '12-24') || ($moisJour >= '01-01' && $moisJour <= '01-01')) {
                return 5;
            }
        }

        foreach ($nuits as $nuit) {
            if (self::saison($nuit) === 'haute') {
                return 3;
            }
        }

        return 1;
    }

    public static function nombreSejoursTermines(PDO $db, string $email, string $jour): int
    {
        $requete = $db->prepare(
            "SELECT COUNT(*) FROM reservation
             WHERE statut = 'CONFIRMEE'
               AND depart <= :jour
               AND upper(trim(email)) = upper(trim(:email))"
        );
        $requete->execute(['jour' => $jour, 'email' => trim($email)]);

        return (int) $requete->fetchColumn();
    }

    public static function remise(PDO $db, array $demande, string $jour, int $sousTotal): array
    {
        $nombreNuits = count(Dates::nuits($demande['arrivee'], $demande['depart']));

        $pourcentageLongueDuree = 0;
        if ($nombreNuits >= 14) {
            $pourcentageLongueDuree = 15;
        } elseif ($nombreNuits >= 7) {
            $pourcentageLongueDuree = 10;
        }

        $pourcentageFidelite = 0;
        $hauteSaison = false;
        foreach (Dates::nuits($demande['arrivee'], $demande['depart']) as $nuit) {
            if (self::saison($nuit) === 'haute') {
                $hauteSaison = true;
                break;
            }
        }

        if (!$hauteSaison) {
            $nombreSejours = self::nombreSejoursTermines($db, (string) $demande['email'], $jour);
            if ($nombreSejours >= 5) {
                $pourcentageFidelite = 8;
            } elseif ($nombreSejours >= 2) {
                $pourcentageFidelite = 5;
            }
        }

        if ($pourcentageLongueDuree > $pourcentageFidelite) {
            $pourcentage = $pourcentageLongueDuree;
            $type = $pourcentageLongueDuree === 0 ? 'aucune' : 'longue durée';
        } elseif ($pourcentageFidelite > $pourcentageLongueDuree) {
            $pourcentage = $pourcentageFidelite;
            $type = 'fidélité';
        } else {
            $pourcentage = $pourcentageLongueDuree;
            $type = $pourcentageLongueDuree === 0 ? 'aucune' : 'longue durée';
        }

        $montant = $pourcentage === 0
            ? 0
            : intdiv($sousTotal * $pourcentage + 50, 100);

        return [
            'type' => $type,
            'pourcentage' => $pourcentage,
            'montant' => $montant,
        ];
    }

    public static function devis(PDO $db, int $idBungalow, int $base, array $demande, string $jour): array
    {
        $detail = [];
        $sousTotal = 0;
        foreach (Dates::nuits($demande['arrivee'], $demande['depart']) as $nuit) {
            $prix = self::prixNuit($base, $nuit);
            $detail[] = [$nuit, $prix];
            $sousTotal += $prix;
        }

        $nombreNuits = count($detail);
        $remise = self::remise($db, $demande, $jour, $sousTotal);
        $net = $sousTotal - $remise['montant'];
        $taxe = (int) $demande['adultes'] * 2000 * min($nombreNuits, 7);
        $total = $net + $taxe;

        $joursAvantArrivee = Dates::ecartJours($jour, $demande['arrivee']);
        if ($joursAvantArrivee >= 0 && $joursAvantArrivee < 7) {
            $acompte = $net;
        } else {
            $avecPourcentage = intdiv($net * 30 + 99, 100);
            $acompte = intdiv($avecPourcentage + 999, 1000) * 1000;
            if ($acompte > $net) {
                $acompte = $net;
            }
        }

        return [
            'nombre_nuits' => $nombreNuits,
            'sous_total' => $sousTotal,
            'remise' => $remise,
            'net' => $net,
            'taxe' => $taxe,
            'total' => $total,
            'acompte' => $acompte,
            'detail' => $detail,
        ];
    }
}
