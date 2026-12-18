<?php
declare(strict_types=1);

namespace Bungalows\Models;

use PDO;

final class Bungalow
{
    public static function capacite(PDO $db, int $id): ?int
    {
        $requete = $db->prepare('SELECT capacite FROM bungalow WHERE id = :id');
        $requete->execute(['id' => $id]);
        $capacite = $requete->fetchColumn();

        return $capacite === false ? null : (int) $capacite;
    }

    public static function prixBase(PDO $db, int $id): ?int
    {
        $requete = $db->prepare('SELECT prix_base FROM bungalow WHERE id = :id');
        $requete->execute(['id' => $id]);
        $prix = $requete->fetchColumn();

        return $prix === false ? null : (int) $prix;
    }
}
