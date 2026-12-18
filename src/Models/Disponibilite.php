<?php
declare(strict_types=1);

namespace Bungalows\Models;

use Bungalows\Dates;
use InvalidArgumentException;
use PDO;

final class Disponibilite
{
    /**
     * Retourne si le bungalow existe et si aucune réservation ou fermeture ne chevauche le séjour.
     *
     * @return array{bungalow_existe: bool, libre: bool}
     */
    public static function verifier(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorerReservationId = null
    ): array {
        $sql = <<<'SQL'
            SELECT
                EXISTS (SELECT 1 FROM bungalow WHERE id = :id_bungalow) AS bungalow_existe,
                (
                    SELECT COUNT(*)
                    FROM (
                        SELECT id
                        FROM reservation
                        WHERE id_bungalow = :id_reservation
                          AND statut = 'CONFIRMEE'
                          AND arrivee < :depart_reservation
                          AND depart > :arrivee_reservation
                          AND id <> COALESCE(:ignorer_reservation, -1)
                        UNION ALL
                        SELECT id
                        FROM fermeture
                        WHERE id_bungalow = :id_fermeture
                          AND debut < :depart_fermeture
                          AND fin > :arrivee_fermeture
                    ) AS conflits
                ) AS nombre_conflits
            SQL;
        $requete = $db->prepare($sql);
        $requete->execute([
            'id_bungalow' => $idBungalow,
            'id_reservation' => $idBungalow,
            'depart_reservation' => $depart,
            'arrivee_reservation' => $arrivee,
            'ignorer_reservation' => $ignorerReservationId,
            'id_fermeture' => $idBungalow,
            'depart_fermeture' => $depart,
            'arrivee_fermeture' => $arrivee,
        ]);
        $resultat = $requete->fetch();

        return [
            'bungalow_existe' => (bool) $resultat['bungalow_existe'],
            'libre' => (int) $resultat['nombre_conflits'] === 0,
        ];
    }

    public static function prochaineArrivee(
        PDO $db,
        int $idBungalow,
        int $nombreNuits,
        string $debutRecherche
    ): ?string {
        if ($nombreNuits < 1 || Dates::lire($debutRecherche) === null) {
            throw new InvalidArgumentException('Le nombre de nuits et la date de recherche doivent être valides.');
        }
        if (Bungalow::capacite($db, $idBungalow) === null) {
            throw new InvalidArgumentException("Le bungalow sélectionné n'existe pas.");
        }

        $finRecherche = Dates::lire($debutRecherche)->modify('+1 year')->format('Y-m-d');
        for ($arrivee = $debutRecherche; $arrivee < $finRecherche; $arrivee = Dates::ajouter($arrivee, 1)) {
            $depart = Dates::ajouter($arrivee, $nombreNuits);
            if (self::verifier($db, $idBungalow, $arrivee, $depart)['libre']) {
                return $arrivee;
            }
        }

        return null;
    }
}
