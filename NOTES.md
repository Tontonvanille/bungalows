# Notes du binome

**Binome :** ANDRETSEHENO CHRISTON
**Groupe / classe :** P18 A

## Repartition du travail

## Architecture choisie

`AccueilController` gere les routes et l'affichage ; `ControleNiveau1`, `Bungalow`, `Disponibilite` et `Tarification` portent les controles et calculs ; `Reservation` enregistre un devis dans une transaction immediate ; `Annulation` calcule la penalite et conserve la ligne annulee.

## Cas limites reperes (au moins 5)

| N° | Exigence | Cas limite | Decision prise | Comment verifie |
|---|---|---|---|---|
| 1 | R13 | Annulation 14, 7 et 5 jours avant (basse saison) | 0 %, 30 % et 70 % du net ; le remboursement et le reste dû ne sont jamais negatifs | Essais d'annulation Rakoto |
| 2 | R14 | Arrivee haute saison et annulation a 28, 13, 4 et 3 jours | Seule la nuit d'arrivee selectionne les seuils doubles | Essais Vanille et comparaison des dates du 14/15 juillet |
| 3 | Annulation logique | Annuler puis reserver le meme bungalow et le meme sejour | La reservation reste en base mais ne bloque plus la disponibilite | Essai en memoire : annulation puis nouvelle reservation |
| 4 | R15 | Deux controles concurrents sans transaction | Les deux voient « libre » et les deux insertions reussissent | `php concurrence.php` |
| 5 | Refus d'annulation | Reservation inconnue, deja annulee ou annulation le jour du depart | Refus sans supprimer ni modifier la reservation | Essais cibles d'Annulation |

## Table de decision de l'annulation

| Palier | Hors haute saison | Haute saison |
|---|---:|---:|
| 14 jours ou plus / 28 jours ou plus | 0 % | 0 % |
| 7 a 13 jours / 14 a 27 jours | 30 % | 30 % |
| 2 a 6 jours / 4 a 13 jours | 70 % | 70 % |
| 0 ou 1 jour, ou arrivee depassee / 0 a 3 jours, ou arrivee depassee | 100 % | 100 % |

## Reponses aux questions

1. 

   | Periode 1 | Periode 2 | Chevauchement ? |
   |---|---|---|
   | 10 → 14 janvier | 14 → 16 janvier | Non |
   | 10 → 14 janvier | 13 → 15 janvier | Oui |
   | 10 → 20 janvier | 12 → 13 janvier | Oui |
   | 10 → 12 janvier | 10 → 12 janvier | Oui |

   Condition : `debut1 < fin2 ET debut2 < fin1`. L'egalite d'un depart et d'une arrivee ne cree donc pas de chevauchement.
2. Le depart a lieu le matin et l'arrivee suivante peut se faire plus tard le même jour, apres le menage. Par exemple, un client quitte le bungalow le 14 janvier au matin et un autre y arrive le 14 janvier dans l'apres-midi : ils n'occupent pas la même nuit. Il faut donc accepter ces deux sejours, qui n'ont aucune nuit en commun.
3. Dans l'exemple C, la fidelite est ecartee par R10 parce que la remise de longue duree est plus forte : 10 % contre 8 %. « Non cumulable » signifie que plusieurs remises peuvent être calculees, mais une seule doit être retenue. Dans l'exemple E, la fidelite est « non applicable » au sens de R9 : des qu'une nuit est de haute saison, le calcul de fidelite n'est pas cre du tout, independamment de sa comparaison avec une autre remise.
4. La taxe compte les sept premieres nuits du sejour, pas les semaines completes ni les 14 nuits entieres. Dans l'exemple F, il y a 14 nuits mais seulement `7 × 2 000 Ar × 2 adultes` sont taxees : `28 000 Ar`.
5. Le 14 juillet est en saison moyenne : le palier de 7 a 13 jours donne 30 %. Le 15 juillet est en haute saison : ses seuils sont doubles, et 13 jours se trouvent dans le palier de 4 a 13 jours, soit 70 %. Seule la nuit d'arrivee determine la saison.
6. Avec `DELETE`, la gerante perdrait l'historique de la reservation (client, sejour et montants enregistres) ainsi que la trace de son annulation (date et penalite/remboursement). La ligne doit rester avec le statut `ANNULEE`.
7. Sans verrou, les deux controles peuvent lire la meme disponibilite avant qu'une insertion soit visible :

   ```
   Client A                 Client B
   verifie : libre
                            verifie : libre
   insere reservation
                            insere reservation
   ```

   `BEGIN IMMEDIATE` prend le verrou d'ecriture des le debut de la transaction, avant le controle de disponibilite. La seconde transaction attend ou echoue sur le verrou ; apres le commit de la premiere, elle refait son controle et voit le bungalow occupe.

## Bogue le plus instructif

Sans transaction, deux clients pouvaient chacun verifier la meme periode avant qu'une insertion soit visible. Le controle de disponibilite ne protegeait donc pas leecriture suivante. `BEGIN IMMEDIATE` reserve le verrou d'ecriture des le debut, et le second controle ne peut valider qu'apres le premier commit ; il constate alors l'occupation.

## Bonus

Le declencheur SQLite refuse aussi une insertion `CONFIRMEE` qui chevauche une autre reservation confirmee, y compris si l'`INSERT` vient d'un autre programme. Il ne rend pas `BEGIN IMMEDIATE` inutile : le declencheur protege l'integrite de la table contre les insertions directes, tandis que la transaction verrouille le controle applicatif de disponibilite (reservations et fermetures) et l'insertion comme une operation indivisible. Le declencheur ne verifie pas les periodes de fermeture et ne remplace donc pas ces controles.
