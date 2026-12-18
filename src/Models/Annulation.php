<?php
declare(strict_types=1);

namespace Bungalows\Models;

use Bungalows\Dates;
use PDO;
use Throwable;

final class Annulation
{
    /**
     * @return array{erreurs: list<string>, penalite?: int, remboursement?: int, reste_du?: int}
     */
    public static function annuler(PDO $db, int $id, string $jour): array
    {
        $transactionOuverte = false;

        try {
            $db->exec('BEGIN IMMEDIATE');
            $transactionOuverte = true;

            if (Dates::lire($jour) === null) {
                $erreurs = ['La date d’annulation doit être une vraie date au format AAAA-MM-JJ.'];
            } else {
                $requete = $db->prepare('SELECT * FROM reservation WHERE id = :id');
                $requete->execute(['id' => $id]);
                $reservation = $requete->fetch();
                $erreurs = [];

                if ($reservation === false) {
                    $erreurs[] = 'Cette réservation est inconnue.';
                } elseif ($reservation['statut'] === 'ANNULEE') {
                    $erreurs[] = 'Cette réservation est déjà annulée.';
                } elseif ($jour >= $reservation['depart']) {
                    $erreurs[] = 'Annulation refusée : le séjour est terminé.';
                }
            }

            if ($erreurs !== []) {
                $db->exec('ROLLBACK');
                $transactionOuverte = false;
                return ['erreurs' => $erreurs];
            }

            $joursAvant = Dates::ecartJours($jour, $reservation['arrivee']);
            $hauteSaison = Tarification::coefficientSaison($reservation['arrivee']) === 150;
            if ($hauteSaison) {
                $pourcentage = match (true) {
                    $joursAvant >= 28 => 0,
                    $joursAvant >= 14 => 30,
                    $joursAvant >= 4 => 70,
                    default => 100,
                };
            } else {
                $pourcentage = match (true) {
                    $joursAvant >= 14 => 0,
                    $joursAvant >= 7 => 30,
                    $joursAvant >= 2 => 70,
                    default => 100,
                };
            }

            $penalite = intdiv((int) $reservation['net'] * $pourcentage + 50, 100);
            $remboursement = max(0, (int) $reservation['verse'] - $penalite);
            $resteDu = max(0, $penalite - (int) $reservation['verse']);

            $miseAJour = $db->prepare(
                "UPDATE reservation
                 SET statut = 'ANNULEE', penalite = :penalite,
                     remboursement = :remboursement, annulee_le = :annulee_le
                 WHERE id = :id AND statut = 'CONFIRMEE'"
            );
            $miseAJour->execute([
                'penalite' => $penalite,
                'remboursement' => $remboursement,
                'annulee_le' => $jour,
                'id' => $id,
            ]);

            if ($miseAJour->rowCount() !== 1) {
                $db->exec('ROLLBACK');
                $transactionOuverte = false;
                return ['erreurs' => ['Cette réservation a déjà été annulée.']];
            }

            $db->exec('COMMIT');
            $transactionOuverte = false;

            return [
                'erreurs' => [],
                'penalite' => $penalite,
                'remboursement' => $remboursement,
                'reste_du' => $resteDu,
            ];
        } catch (Throwable $erreur) {
            if ($transactionOuverte) {
                $db->exec('ROLLBACK');
            }
            throw $erreur;
        }
    }
}
