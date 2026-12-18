<?php
declare(strict_types=1);

namespace Bungalows\Models;

use Bungalows\Dates;
use PDO;
use RuntimeException;
use Throwable;

final class Reservation
{
    /**
     * @param array{id_bungalow: int, nom_client: string, email: string, arrivee: string, depart: string, adultes: int, enfants: int} $demande
     * @return array{erreurs: list<string>, id?: int, devis?: array}
     */
    public static function creer(PDO $db, array $demande, string $jour): array
    {
        $transactionOuverte = false;

        try {
            $db->exec('BEGIN IMMEDIATE');
            $transactionOuverte = true;

            $capacite = Bungalow::capacite($db, $demande['id_bungalow']);
            $erreurs = ControleNiveau1::valider($demande, $jour, $capacite);
            $datesValides = ControleNiveau1::datesValides($demande, $jour);

            if ($datesValides && $capacite === null) {
                $erreurs[] = "Le bungalow sélectionné n'existe pas.";
            }

            if ($erreurs === []) {
                $nombreNuits = Dates::ecartJours($demande['arrivee'], $demande['depart']);
                $minimum = Tarification::dureeMinimale($demande['arrivee'], $demande['depart']);
                if ($nombreNuits < $minimum) {
                    $erreurs[] = "Séjour minimal : {$minimum} nuits minimum.";
                }

                $disponibilite = Disponibilite::verifier(
                    $db,
                    $demande['id_bungalow'],
                    $demande['arrivee'],
                    $demande['depart']
                );
                if (!$disponibilite['libre']) {
                    $erreurs[] = "Le bungalow n'est pas disponible pour ces dates.";
                }
            }

            if ($erreurs !== []) {
                $db->exec('ROLLBACK');
                $transactionOuverte = false;
                return ['erreurs' => $erreurs];
            }

            $prixBase = Bungalow::prixBase($db, $demande['id_bungalow']);
            if ($prixBase === null) {
                throw new RuntimeException("Le bungalow sélectionné n'existe pas.");
            }
            $devis = Tarification::devis($db, $demande['id_bungalow'], $prixBase, $demande, $jour);

            $requete = $db->prepare(
                "INSERT INTO reservation
                    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
                 VALUES
                    (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants, 'CONFIRMEE', :net, :taxe, :verse, :cree_le)"
            );
            $requete->execute([
                'id_bungalow' => $demande['id_bungalow'],
                'nom_client' => $demande['nom_client'],
                'email' => $demande['email'],
                'arrivee' => $demande['arrivee'],
                'depart' => $demande['depart'],
                'adultes' => $demande['adultes'],
                'enfants' => $demande['enfants'],
                'net' => $devis['net'],
                'taxe' => $devis['taxe'],
                'verse' => $devis['acompte'],
                'cree_le' => $jour,
            ]);

            $id = (int) $db->lastInsertId();
            $db->exec('COMMIT');
            $transactionOuverte = false;

            return ['erreurs' => [], 'id' => $id, 'devis' => $devis];
        } catch (Throwable $erreur) {
            if ($transactionOuverte) {
                $db->exec('ROLLBACK');
            }
            throw $erreur;
        }
    }
}
