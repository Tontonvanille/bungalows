# Notes du binôme

**Binôme :** ANDRETSEHENO CHRISTON
**Groupe / classe :** P18 A

## Répartition du travail

| Niveau | Personne A |
|---|---|---|
| 1 | | |
| 2 | | |
| 3 | | |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | | | | |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. 

   | Période 1 | Période 2 | Chevauchement ? |
   |---|---|---|
   | 10 → 14 janvier | 14 → 16 janvier | Non |
   | 10 → 14 janvier | 13 → 15 janvier | Oui |
   | 10 → 20 janvier | 12 → 13 janvier | Oui |
   | 10 → 12 janvier | 10 → 12 janvier | Oui |

   Condition : `debut1 < fin2 ET debut2 < fin1`. L'égalité d'un départ et d'une arrivée ne crée donc pas de chevauchement.
2. Le départ a lieu le matin et l'arrivée suivante peut se faire plus tard le même jour, après le ménage. Par exemple, un client quitte le bungalow le 14 janvier au matin et un autre y arrive le 14 janvier dans l'après-midi : ils n'occupent pas la même nuit. Il faut donc accepter ces deux séjours, qui n'ont aucune nuit en commun.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
