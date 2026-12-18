<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Models\Bungalow;
use Bungalows\Models\Disponibilite;
use Bungalows\Models\Reservation;
use Bungalows\Models\Tarification;

$fichier = tempnam(sys_get_temp_dir(), 'bungalows-concurrence-');
if ($fichier === false) {
    throw new RuntimeException('Impossible de créer la base temporaire.');
}

$connecter = static function (string $chemin): PDO {
    $db = new PDO('sqlite:' . $chemin, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 0,
    ]);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 0');
    return $db;
};

$inserer = static function (PDO $db, array $demande, string $jour): void {
    $prixBase = Bungalow::prixBase($db, $demande['id_bungalow']);
    if ($prixBase === null) {
        throw new RuntimeException('Bungalow de démonstration introuvable.');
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
};

$jour = '2026-12-18';
$baseDemande = [
    'id_bungalow' => 1,
    'nom_client' => 'Client de démonstration',
    'email' => 'concurrence@exemple.mg',
    'arrivee' => '2027-02-10',
    'depart' => '2027-02-13',
    'adultes' => 2,
    'enfants' => 0,
];

try {
    $initialisation = new PDO('sqlite:' . $fichier, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $initialisation->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $initialisation->exec(file_get_contents(__DIR__ . '/seed.sql'));
    unset($initialisation);

    $db1 = $connecter($fichier);
    $db2 = $connecter($fichier);

    $controleA = Disponibilite::verifier(
        $db1,
        $baseDemande['id_bungalow'],
        $baseDemande['arrivee'],
        $baseDemande['depart']
    );
    $controleB = Disponibilite::verifier(
        $db2,
        $baseDemande['id_bungalow'],
        $baseDemande['arrivee'],
        $baseDemande['depart']
    );
    if (!$controleA['libre'] || !$controleB['libre']) {
        throw new RuntimeException('Le créneau libre de la démonstration sans verrou est occupé.');
    }
    $inserer($db1, $baseDemande, $jour);
    $inserer($db2, $baseDemande, $jour);
    echo "Sans verrou : les deux contrôles lisent « libre » puis les deux insertions réussissent.\n";

    $demandeVerrouillee = $baseDemande;
    $demandeVerrouillee['id_bungalow'] = 2;
    $demandeVerrouillee['email'] = 'verrou@exemple.mg';
    $demandeVerrouillee['arrivee'] = '2027-04-10';
    $demandeVerrouillee['depart'] = '2027-04-13';
    $db1->exec('BEGIN IMMEDIATE');
    $premiereVerification = Disponibilite::verifier(
        $db1,
        $demandeVerrouillee['id_bungalow'],
        $demandeVerrouillee['arrivee'],
        $demandeVerrouillee['depart']
    );
    if (!$premiereVerification['libre']) {
        $db1->exec('ROLLBACK');
        throw new RuntimeException('Le créneau libre de la démonstration verrouillée est occupé.');
    }
    $inserer($db1, $demandeVerrouillee, $jour);

    try {
        $secondeTentative = Reservation::creer($db2, $demandeVerrouillee, $jour);
        if ($secondeTentative['erreurs'] === []) {
            throw new RuntimeException('La seconde réservation a réussi pendant le verrou.');
        }
        echo "Avec BEGIN IMMEDIATE : seconde demande refusée pendant la transaction.\n";
    } catch (PDOException $erreur) {
        if (!str_contains(strtolower($erreur->getMessage()), 'locked')) {
            throw $erreur;
        }
        echo "Avec BEGIN IMMEDIATE : seconde demande bloquée par le verrou d'écriture.\n";
    }

    $db1->exec('COMMIT');
    $secondeTentative = Reservation::creer($db2, $demandeVerrouillee, $jour);
    if ($secondeTentative['erreurs'] === []) {
        throw new RuntimeException('La seconde réservation aurait dû être refusée après le commit.');
    }
    echo "Après le commit : le contrôle protégé refuse la seconde demande, bungalow occupé.\n";
} finally {
    unset($db1, $db2);
    if (is_file($fichier)) {
        unlink($fichier);
    }
    if (is_file($fichier . '-journal')) {
        unlink($fichier . '-journal');
    }
    if (is_file($fichier . '-wal')) {
        unlink($fichier . '-wal');
    }
    if (is_file($fichier . '-shm')) {
        unlink($fichier . '-shm');
    }
}
