<?php
declare(strict_types=1);

namespace Bungalows\Controllers;

use Bungalows\Base;
use Bungalows\Models\Bungalow;
use Bungalows\Models\ControleNiveau1;
use Bungalows\Models\Disponibilite;

final class AccueilController
{
    public function afficher(): void
    {
        $this->page();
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

        $this->page([
            'jour' => $jour,
            'saisie' => $saisie,
            'resultat' => [
                'erreurs' => $erreurs,
                'lignes' => $erreurs === [] ? [['Résultat', 'Demande acceptable']] : [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
    }

    private function page(array $extra = []): void
    {
        $db = Base::ouvrir();
        \Flight::render('accueil', $extra + [
            'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
            'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
            'jour' => $this->jourDuFormulaire(),
            'saisie' => [],
            'resultat' => null,
            'message' => null,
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
