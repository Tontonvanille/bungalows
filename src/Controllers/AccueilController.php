<?php
declare(strict_types=1);

namespace Bungalows\Controllers;

use Bungalows\Base;
use Bungalows\Models\Annulation;
use Bungalows\Models\Bungalow;
use Bungalows\Models\ControleNiveau1;
use Bungalows\Models\Disponibilite;
use Bungalows\Models\Reservation;
use Bungalows\Models\Tarification;

final class AccueilController
{
    public function afficher(): void
    {
        $extra = [];
        $query = \Flight::request()->query;
        if ((string) $query->rechercher === '1') {
            $idBungalow = (int) $query->id_bungalow;
            $nombreNuits = filter_var($query->nuits_recherche, FILTER_VALIDATE_INT);
            $debutRecherche = (string) $query->debut_recherche;
            $db = Base::ouvrir();
            $erreur = null;
            $prochaineArrivee = null;

            if ($nombreNuits === false || $nombreNuits < 1 || \Bungalows\Dates::lire($debutRecherche) === null) {
                $erreur = 'Saisissez un nombre de nuits positif et une date de début valide.';
            } elseif (Bungalow::capacite($db, $idBungalow) === null) {
                $erreur = "Le bungalow sélectionné n'existe pas.";
            } else {
                $prochaineArrivee = Disponibilite::prochaineArrivee(
                    $db,
                    $idBungalow,
                    $nombreNuits,
                    $debutRecherche
                );
            }

            $extra['rechercheDisponibilite'] = [
                'id_bungalow' => $idBungalow,
                'nuits' => $nombreNuits === false ? (string) $query->nuits_recherche : $nombreNuits,
                'debut' => $debutRecherche,
                'arrivee' => $prochaineArrivee,
                'erreur' => $erreur,
            ];
        }

        $this->page($extra);
    }

    public function calculerDevis(): void
    {
        $saisie = $this->demande();
        $jour = $this->jourDuFormulaire();
        $db = null;
        $capacite = null;

        if (ControleNiveau1::datesValides($saisie, $jour)) {
            $db = Base::ouvrir();
            $capacite = Bungalow::capacite($db, $saisie['id_bungalow']);
        }

        $erreurs = ControleNiveau1::valider($saisie, $jour, $capacite);

        if (ControleNiveau1::datesValides($saisie, $jour) && $capacite === null) {
            $erreurs[] = "Le bungalow sélectionné n'existe pas.";
        }

        if ($erreurs === [] && $db !== null) {
            $disponibilite = Disponibilite::verifier(
                $db,
                $saisie['id_bungalow'],
                $saisie['arrivee'],
                $saisie['depart']
            );

            if (!$disponibilite['libre']) {
                $erreurs[] = "Le bungalow n'est pas disponible pour ces dates.";
            }
        }

        if (
            $erreurs === []
            || (\count($erreurs) === 1 && str_starts_with($erreurs[0], "Le bungalow n'est pas disponible"))
        ) {
            if (ControleNiveau1::datesValides($saisie, $jour)) {
                $nbNuits = \Bungalows\Dates::ecartJours($saisie['arrivee'], $saisie['depart']);
                $minimum = Tarification::dureeMinimale($saisie['arrivee'], $saisie['depart']);
                if ($nbNuits < $minimum) {
                    $erreurs[] = "Séjour minimal : {$minimum} nuits minimum.";
                }
            }
        }

        $lignes = [];
        $detail = [];
        $reservable = false;

        if ($erreurs === [] && $db !== null) {
            $prixBase = Bungalow::prixBase($db, $saisie['id_bungalow']);
            if ($prixBase !== null) {
                $devis = Tarification::devis($db, $saisie['id_bungalow'], $prixBase, $saisie, $jour);
                $remise = $devis['remise'];
                $libelleRemise = $remise['type'] === 'aucune'
                    ? 'Aucune remise'
                    : "{$remise['type']} {$remise['pourcentage']} %";

                $lignes = [
                    ['libelle' => 'Nombre de nuits', 'valeur' => $devis['nombre_nuits'], 'format' => 'nuits'],
                    ['libelle' => 'Sous-total', 'valeur' => $devis['sous_total'], 'format' => 'prix'],
                    [
                        'libelle' => 'Remise',
                        'valeur' => $libelleRemise,
                        'format' => 'remise',
                        'montant' => $remise['montant'],
                    ],
                    ['libelle' => 'Net', 'valeur' => $devis['net'], 'format' => 'prix'],
                    ['libelle' => 'Taxe de séjour', 'valeur' => $devis['taxe'], 'format' => 'prix'],
                    ['libelle' => 'Total', 'valeur' => $devis['total'], 'format' => 'prix'],
                    ['libelle' => 'Acompte', 'valeur' => $devis['acompte'], 'format' => 'prix'],
                ];
                $detail = $devis['detail'];
                $reservable = true;
            }
        }

        $this->page([
            'jour' => $jour,
            'saisie' => $saisie,
            'resultat' => [
                'erreurs' => $erreurs,
                'lignes' => $lignes,
                'detail' => $detail,
                'reservable' => $reservable,
            ],
        ]);
    }

    public function reserver(): void
    {
        $saisie = $this->demande();
        $jour = $this->jourDuFormulaire();
        $resultat = Reservation::creer(Base::ouvrir(), $saisie, $jour);

        if ($resultat['erreurs'] !== []) {
            $this->page([
                'jour' => $jour,
                'saisie' => $saisie,
                'resultat' => [
                    'erreurs' => $resultat['erreurs'],
                    'lignes' => [],
                    'detail' => [],
                    'reservable' => false,
                ],
            ]);
            return;
        }

        $this->page([
            'jour' => $jour,
            'saisie' => $saisie,
            'message' => [
                'type' => 'ok',
                'texte' => "Réservation n°{$resultat['id']} confirmée. Acompte versé : "
                    . number_format($resultat['devis']['acompte'], 0, ',', ' ') . ' Ar.',
            ],
        ]);
    }

    public function annuler(string $id): void
    {
        $jour = $this->jourDuFormulaire();
        $resultat = Annulation::annuler(Base::ouvrir(), (int) $id, $jour);

        if ($resultat['erreurs'] !== []) {
            $message = ['type' => 'erreur', 'texte' => implode(' ', $resultat['erreurs'])];
        } else {
            $message = [
                'type' => 'ok',
                'texte' => 'Réservation annulée. Pénalité : '
                    . number_format($resultat['penalite'], 0, ',', ' ')
                    . ' Ar ; remboursement : '
                    . number_format($resultat['remboursement'], 0, ',', ' ')
                    . ' Ar ; reste dû : '
                    . number_format($resultat['reste_du'], 0, ',', ' ') . ' Ar.',
            ];
        }

        $this->page(['jour' => $jour, 'message' => $message]);
    }

    private function page(array $extra = []): void
    {
        $db = Base::ouvrir();
        \Flight::render('accueil', $extra + [
            'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
            'reservations' => $db->query(
                'SELECT r.*, b.nom AS bungalow,
                        MAX(0, COALESCE(r.penalite, 0) - r.verse) AS reste_du
                 FROM reservation r
                 JOIN bungalow b ON b.id = r.id_bungalow
                 ORDER BY r.arrivee, r.id'
            )->fetchAll(),
            'jour' => $this->jourDuFormulaire(),
            'saisie' => [],
            'resultat' => null,
            'message' => null,
            'rechercheDisponibilite' => null,
        ]);
    }

    private function demande(): array
    {
        $d = \Flight::request()->data;
        return [
            'id_bungalow' => (int) $d->id_bungalow,
            'nom_client' => trim((string) $d->nom_client),
            'email' => trim((string) $d->email),
            'arrivee' => (string) $d->arrivee,
            'depart' => (string) $d->depart,
            'adultes' => (int) $d->adultes,
            'enfants' => (int) $d->enfants,
        ];
    }

    private function jourDuFormulaire(): string
    {
        $d = \Flight::request()->data;
        $jour = (string) ($d->jour ?: \Flight::request()->query->jour);
        return $jour !== '' ? $jour : date('Y-m-d');
    }
}
