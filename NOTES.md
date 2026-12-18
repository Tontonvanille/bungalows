# Notes du binôme

**Binôme :** ANDRETSEHENO CHRISTON
**Groupe / classe :** P18 A

## Repartition du travail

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

   Condition : `debut1 < fin2 ET debut2 < fin1`. L'egalite d'un depart et d'une arrivee ne cree donc pas de chevauchement.
2. Le depart a lieu le matin et l'arrivee suivante peut se faire plus tard le même jour, apres le menage. Par exemple, un client quitte le bungalow le 14 janvier au matin et un autre y arrive le 14 janvier dans l'apres-midi : ils n'occupent pas la même nuit. Il faut donc accepter ces deux sejours, qui n'ont aucune nuit en commun.
3. Dans l'exemple C, la fidelite est ecartee par R10 parce que la remise de longue duree est plus forte : 10 % contre 8 %. « Non cumulable » signifie que plusieurs remises peuvent être calculees, mais une seule doit être retenue. Dans l'exemple E, la fidelite est « non applicable » au sens de R9 : des qu'une nuit est de haute saison, le calcul de fidelite n'est pas cre du tout, independamment de sa comparaison avec une autre remise.
4. La taxe compte les sept premieres nuits du sejour, pas les semaines completes ni les 14 nuits entieres. Dans l'exemple F, il y a 14 nuits mais seulement `7 × 2 000 Ar × 2 adultes` sont taxees : `28 000 Ar`.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
