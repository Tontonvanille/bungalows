<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public public/index.php
$chemin = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$fichier = is_string($chemin) ? realpath(__DIR__ . $chemin) : false;

if (
    $chemin !== '/index.php'
    && $fichier !== false
    && str_starts_with($fichier, __DIR__ . DIRECTORY_SEPARATOR)
    && is_file($fichier)
) {
    return false;
}

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Controllers\AccueilController;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

$controleurAccueil = new AccueilController();
Flight::route('GET /', [$controleurAccueil, 'afficher']);
Flight::route('POST /devis', [$controleurAccueil, 'calculerDevis']);
Flight::route('POST /reserver', [$controleurAccueil, 'reserver']);
Flight::route('POST /annuler/@id', [$controleurAccueil, 'annuler']);

Flight::start();
