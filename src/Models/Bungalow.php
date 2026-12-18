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
}
