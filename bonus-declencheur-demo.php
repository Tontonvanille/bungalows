<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;

$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__ . '/seed.sql'));
$db->exec(file_get_contents(__DIR__ . '/bonus-declencheur.sql'));

$insertion = static function (PDO $db, string $nom, string $email): void {
    $requete = $db->prepare(
        "INSERT INTO reservation
            (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
         VALUES
            (2, :nom_client, :email, '2027-04-10', '2027-04-13', 1, 0, 'CONFIRMEE', 100000, 0, 30000, '2026-12-18')"
    );
    $requete->execute(['nom_client' => $nom, 'email' => $email]);
};

$insertion($db, 'Premier client', 'premier@exemple.mg');
echo "Premier INSERT direct : accepté.\n";

try {
    $insertion($db, 'Second client', 'second@exemple.mg');
    throw new RuntimeException('Le déclencheur aurait dû refuser le second INSERT.');
} catch (PDOException $erreur) {
    if (!str_contains($erreur->getMessage(), 'CHEVAUCHEMENT')) {
        throw $erreur;
    }
    echo "Second INSERT direct chevauchant : refusé (CHEVAUCHEMENT).\n";
}
