# Étape 7 — Tableaux de bord

Couvre F05 (graphiques et comparaisons), F06 (comparaison mensuelle et trimestrielle), les écrans 1 à 4 du CDC §8.2 et les maquettes 02 à 05. La version mobile (maquette 14) est la même page, qui s'empile sur petit écran. Bibliothèque ajoutée : `chart.js` 4.6, imposée par le plan.

## Écrans

| Écran | Permission | Contenu |
|---|---|---|
| **Tableau de bord** (`/tableau-de-bord`) | `voir_tableau_de_bord` | Jauge du score global avec couleur de statut et écart par rapport au mois précédent (▲/▼) ; courbe des 6 derniers mois ; avis du mois, indicateurs suivis, non-conformités, actions en retard ; 5 cartes de dimensions (poids, score, statut, écart) ; points d'attention ; CSAT, NPS et CES avec objectifs et derniers commentaires ; répartition du plan d'action |
| **Dimensions** (`/dimensions?code=D1`) | `voir_dimensions` | Onglets D1 à D5 ; score, poids, contribution au score global ; tableau des indicateurs (valeur, objectif, seuil, score, statut, écart vs mois précédent) ; barres des scores avec ligne de seuil ; évolution mensuelle ; observations de la dimension |
| **Satisfaction client** (`/satisfaction`) | `voir_satisfaction` | CSAT, NPS et CES face à leurs objectifs, nombre de réponses, échantillon insuffisant ; répartition promoteurs / passifs / détracteurs ; répartition CSAT ; évolution sur 6 mois ; tableau par point de contact ; commentaires filtrables (positifs, neutres, négatifs) |
| **Comparaisons** (`/comparaisons`) | `voir_comparaisons` | Mois par mois (courbes + tableau avec écart) ; trimestre par trimestre (barres + tableau) ; entre sites du même client sur le même mois ; lecture automatique des résultats |

Sur chaque écran :
- un sélecteur de site (si le client en a plusieurs) et un sélecteur de mois ;
- le choix est gardé dans l'adresse (`?site=&periode=`) et pendant la session ;
- le logo du client s'affiche à côté (co-branding, CDC §8.1).

Les écrans et Chart.js sont chargés à la demande : la connexion et le questionnaire QR restent légers.

## Règles

- Les tableaux de bord lisent les scores **enregistrés** par le moteur de calcul. Ils ne recalculent rien.
- Les évaluations au **brouillon** ne sont jamais affichées. Une évaluation **ouverte** ou **en revue** s'affiche avec la mention « scores provisoires ». Une évaluation clôturée est figée.
- Écart : différence avec la dernière évaluation publiée avant le mois choisi.
- **Trimestre** : moyenne simple des mois évalués du trimestre (un mois manquant n'est pas compté).
- Tonalité d'un commentaire : positif si NPS 9-10, neutre si 7-8, négatif si 0-6 (sans NPS, le CSAT tranche).
- Actions en retard : statut « En retard », ou échéance passée sans réalisation. Le passage automatique au statut « En retard » arrive à l'étape 8.
- Cloisonnement : un utilisateur client ne voit que les sites de son entreprise (403 sinon). Chaque écran exige sa propre permission.

## API `/api/v1` (paramètre facultatif `?periode=`)

| Route | Contenu |
|---|---|
| GET `/sites/{id}/tableau-de-bord` | Écran 1 |
| GET `/sites/{id}/dimensions/{D1…D5}` | Écran 2 |
| GET `/sites/{id}/satisfaction` | Écran 3 (mois de l'évaluation choisie, sinon mois en cours) |
| GET `/sites/{id}/comparaisons` | Écran 4 : `mois`, `trimestres`, `sites`, `lecture` |

Chaque réponse contient aussi `site`, `client` (avec `logo_url`), `periodes` (mois disponibles), `periode`, `evaluation` (statut, provisoire) et `precedente`.

## Données de démonstration (recette R5)

`DemoHistoriqueSeeder` ajoute juillet, août et septembre 2026, clôturés. Chaque mois comporte :
- 13 saisies ;
- 40 réponses QR, dont 3 commentaires ;
- 4 actions échues ;
- des observations.

`DemoEvaluationSeeder` ajoute 4 commentaires aux réponses d'octobre.

| Mois | Score global | D5 (actions dans les délais) |
|---|---|---|
| Juillet 2026 | **63,54**, calculé à la main dans le seeder | 2 sur 4 = 50 |
| Août 2026 | 70,92 | 2 sur 4 = 50 |
| Septembre 2026 | 74,08 | 3 sur 4 = 75 |
| Octobre 2026 (ouvert) | 74,81 | 3 sur 5 = 60 |
| **T3 2026** | (63,54 + 70,92 + 74,08) ÷ 3 = **69,51** | 58,33 |

Pour ajouter cet historique à une base existante sans rien effacer :

```
php artisan db:seed --class=DemoHistoriqueSeeder
php artisan db:seed --class=DemoEvaluationSeeder
```

(Le second remet aussi les saisies démo d'octobre à leurs valeurs d'origine si l'évaluation est encore ouverte.) Sur une base neuve, `php artisan migrate:fresh --seed` fait tout.

## Points à valider avec RTA

- Les clients voient-ils les scores **provisoires** d'une évaluation en cours, ou seulement les mois clôturés ?
- Trimestre = moyenne simple des mois évalués, ou moyenne pondérée par les réponses ?
- La « lecture des résultats » est générée automatiquement. Le consultant pourra-t-il la compléter (étape 9, rapport) ?
- La comparaison entre sites porte sur le même mois. Le benchmark anonymisé entre clients (F18) n'est pas prévu à ce stade.

## Tests automatisés

`$env:XDEBUG_MODE='off'; php artisan test --compact` : 168 tests, dont 9 pour l'étape 7 :
- R5 : juillet calculé à la main ;
- R5 : comparaisons mensuelles et trimestrielles ;
- accueil ;
- détail d'une dimension ;
- satisfaction et évolution ;
- brouillon masqué ;
- site sans évaluation ;
- droits et cloisonnement.

## Tests manuels

Se connecter avec `manager@doualair.test` / `password`.

1. Tableau de bord : jauge à 74,81 (Conforme), « ▲ +0,73 pt par rapport à septembre (74,08) », mention « scores provisoires ». La courbe montre juillet à octobre.
2. Choisir « Juillet 2026 » : score 63,54, « À surveiller », pas d'écart (premier mois).
3. Cliquer sur la carte D1 : écran Dimensions, onglet D1, 5 indicateurs. AV-D1-01 affiche 2,5 min pour un objectif ≤ 2 min et « ▲ +13,33 pt ». Choisir septembre : 3 observations.
4. Satisfaction client : CSAT 70 %, NPS +30, CES 70 %. Anneau 25 / 15 / 10. Le filtre « Négatifs » laisse 1 commentaire.
5. Comparaisons, « Mois par mois » : D5 vaut 50, 50, 75, 60. « Trimestre par trimestre » : T3 2026 = 69,51. « Entre sites » : un seul site.
6. Ouvrir la même adresse sur un smartphone : les cartes s'empilent et les graphiques restent lisibles (maquette 14).
7. Se connecter en `responsable@doualair.test` : le menu ne propose que « Plan d'action », et `/tableau-de-bord` renvoie à l'accueil.
8. Se connecter en `consultant@cxentrix237.test`, choisir un autre client sans évaluation : message « Aucune évaluation publiée pour ce site ».
