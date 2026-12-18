# Bungalows de Nosy Be : projet de départ

Projet de départ du TP Flight PHP. Les modifications à faire sont décrites dans `tp-etudiant.md`.

## Démarrage

```bash
composer install
php -S localhost:8000 -t public public/index.php    # puis ouvrir http://localhost:8000
```

La base SQLite `data/bungalows.sqlite` est créée au premier appel, à partir de `schema.sql` et `seed.sql`.
Pour repartir de zéro : supprimer ce fichier.

Pour exécuter la démonstration de concurrence sur une base temporaire :

```bash
php concurrence.php
```

Le déclencheur de défense en profondeur et sa démonstration avec deux insertions SQL directes :

```bash
php bonus-declencheur-demo.php
```

Le déclencheur complète `BEGIN IMMEDIATE` sans le remplacer : il bloque les insertions chevauchantes, y compris celles provenant d'un autre programme, tandis que la transaction protège le couple vérification/insertion contre une course concurrente et garantit leur atomicité.

## Contenu

| Fichier | Rôle |
|---|---|
| `public/index.php` | Routeur du serveur PHP local et déclaration des routes Flight |
| `src/Controllers/AccueilController.php` | Contrôleur : traite l'accueil et le formulaire de devis |
| `src/Models/ControleNiveau1.php`, `src/Models/Disponibilite.php` | Modèles métier : validation et disponibilité |
| `src/Models/Reservation.php`, `src/Models/Annulation.php` | Réservation transactionnelle et annulation logique |
| `app/views/accueil.php` | Vue : formulaire, résultat et réservations |
| `src/Base.php` | Connexion SQLite |
| `src/Dates.php` | Petits outils de dates |
| `schema.sql`, `seed.sql` | Tables et données de démonstration |
| `concurrence.php` | Démonstration du risque de double réservation et du verrou SQLite |
| `bonus-declencheur.sql` | Déclencheur SQLite empêchant les réservations confirmées chevauchantes |
| `bonus-declencheur-demo.php` | Vérification du déclencheur avec deux insertions SQL directes |
| `NOTES.md` | Notes du binôme, à compléter |
| `journal/modele-journal.md` | Modèle du journal de bord individuel : à copier en `journal/journal-ETU<numéro>.md` |
| `journal/modele-journal-ia.md` | Modèle du journal d'usage de l'IA individuel : à copier en `journal/journal-ia-ETU<numéro>.md` |

## Dépôt public

Le projet est hébergé sur un dépôt public (GitHub ou GitLab.com), un par binôme. Le dossier `journal/` y est envoyé avec le code, un journal par personne : poussez après chaque commit (`git push`), étiquettes comprises (`git push --tags`). La marche à suivre est dans `tp-etudiant.md`, section 1.3.
