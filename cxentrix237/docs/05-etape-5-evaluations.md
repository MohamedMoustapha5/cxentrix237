# Étape 5 — Évaluations terrain

Réservée au personnel RTA qui a la permission `realiser_evaluations` (consultant et super administrateur). Couvre l'UC06 de bout en bout : F05 (saisie), F06 (calculs), F07 (non-conformités) et F08 (observations).

## Cycle de vie (dossier de modélisation, figure 15)

| État | Ce qui est possible | Passage suivant |
|---|---|---|
| **Brouillon** | Préparer la campagne d'un site pour un mois ; supprimer le brouillon | « Ouvrir » une fois le mois commencé |
| **Ouverte** | Saisir la grille, rédiger les observations, créer les actions ; chaque saisie recalcule les scores | « Passer en revue » si aucun point bloquant |
| **En revue** | Lecture seule | « Demander des corrections » (retour à Ouverte) ou « Valider et clôturer » |
| **Clôturée** | Lecture seule ; scores et statuts figés | Archivée automatiquement après 24 mois |

Avant la revue **et** avant la clôture, l'API vérifie (CDC §7.4) :

1. chaque indicateur saisi à la main a une valeur, une note ou N/A ;
2. chaque indicateur **non conforme** (rouge) porte au moins une action corrective non annulée ;
3. chaque indicateur **à surveiller** (orange) porte une recommandation, ou une action.

Sinon la transition est refusée (409) avec la liste des points à traiter.

## Écrans React

| Écran | Contenu |
|---|---|
| **Évaluation terrain** (`/evaluations`) | Évaluations du client actif (période, site, état, score global, consultant) ; « Nouvelle évaluation » (site + mois) |
| **Fiche d'évaluation** (`/evaluations/{id}`, maquette 06) | Bandeau Brouillon → Ouverte → En revue → Clôturée ; un onglet par dimension (`D1 · 5/5`, `D5 · auto`) ; grille de saisie ; score de la dimension et score global calculés en direct ; avancement ; points bloquants ; boutons de transition ; non-conformités avec « Créer une action » et « Recommandation » ; observations ; actions issues de l'évaluation |

Saisie dans la grille :

- note 0-4 : boutons 0 à 4 et N/A, enregistrés au clic ;
- taux, délai, valeur : champ numérique enregistré en quittant le champ (ou Entrée), bouton N/A ;
- CSAT, NPS, CES : valeur automatique dès qu'il y a des réponses QR dans le mois (sinon saisie manuelle possible) ; la mention « échantillon insuffisant » s'affiche sous 30 réponses ;
- D5 : taux automatique tiré du plan d'action, jamais saisi.

Le calcul est fait par l'API (le même moteur qu'à l'étape 3) : l'écran affiche toujours le score enregistré.

## API `/api/v1`

| Méthode | Route | Rôle |
|---|---|---|
| GET | `/periodes` | Mois disponibles (`commencee` : mois déjà commencé) |
| GET | `/clients/{id}/evaluations` | Évaluations d'un client, de la plus récente à la plus ancienne |
| POST | `/sites/{id}/evaluations` | Créer un brouillon (`id_periode`) ; une seule évaluation par site et par mois ; le client doit avoir exactement un module actif |
| GET | `/evaluations/{id}` | Fiche complète : grille par dimension, scores, avancement, `controles`, `transitions`, observations, actions, responsables possibles |
| DELETE | `/evaluations/{id}` | Supprimer un brouillon |
| POST | `/evaluations/{id}/ouverture` · `/calcul` · `/revue` · `/corrections` · `/cloture` | Transitions ; chacune renvoie la fiche à jour, ou 409 avec `message` et `details` |
| PUT | `/evaluations/{id}/mesures` | `{ mesures: [{ id_indicateur, valeur, note, non_applicable }] }` ; tout à vide efface la saisie ; recalcul immédiat |
| POST / PUT / DELETE | `/evaluations/{id}/observations`, `/observations/{id}` | Constat, point fort, recommandation (indicateur facultatif) |
| POST | `/evaluations/{id}/actions` | Action corrective : description, responsable (utilisateur actif du client), échéance (pas dans le passé), priorité, indicateur ; trace dans l'historique de l'action |

## Règles de gestion

- Valeurs refusées hors limites (UC06, scénario 3a) : note de 0 à 4 ; taux et CSAT/CES de 0 à 100 ; NPS de −100 à +100 ; délai de 0 à 10 000.
- La date et l'auteur de chaque saisie sont enregistrés (`mesure.date_saisie`, `mesure.id_saisi_par`).
- Une évaluation figée affiche les indicateurs effectivement mesurés, même désactivés depuis ; ses scores ne sont plus jamais recalculés.
- Archivage : commande `php artisan cxentrix:archiver`, planifiée chaque nuit à 2 h ; durée dans `config/cxentrix.php` (`evaluation.duree_archivage_mois`, 24 mois proposés par le CDC).
- Les refus métier passent par `App\Exceptions\RegleMetierException` (409, message en français).

## Points à valider avec RTA

- Contrôles avant revue : saisie complète, action pour chaque rouge, recommandation pour chaque orange.
- La revue est en lecture seule : toute correction repasse par « Ouverte ».
- Une évaluation ne s'ouvre qu'une fois son mois commencé.
- Les actions ne peuvent être confiées qu'aux utilisateurs du client (manager, direction, responsable d'action), pas au personnel RTA.
- Une évaluation clôturée affiche ses scores figés, mais les objectifs et seuils actuels du référentiel (non historisés).

## Reporté

- Suivi des actions (statuts, vérification par le consultant, passage « En retard ») et écran « Plan d'action » : étape 8.
- Formulaire QR public : étape 6. D'ici là, CSAT, NPS et CES viennent des réponses de démonstration.
- Alerte e-mail sur non-conformité : étape 10.

## Tests automatisés

`$env:XDEBUG_MODE='off'; php artisan test --compact` : 142 tests, dont 21 pour l'étape 5 (liste, fiche, création unique, client sans module, saisie et recalcul, valeurs hors limites, indicateurs automatiques, N/A, observations, actions, transitions, clôture qui fige, archivage).

## Tests manuels

Se connecter avec `consultant@cxentrix237.test` / `password`, client DOUALAIR SA.

1. Évaluation terrain : la ligne « Octobre 2026 · Ouverte · 74,81 Conforme » apparaît. Cliquer sur « Ouvrir la fiche ».
2. Onglets : `D1 · 5/5`, `D2 · 1/1`, `D3 · 4/4`, `D4 · 3/3`, `D5 · auto`. Le bloc « À traiter avant la revue » liste 5 points et le bouton « Passer l'évaluation en revue » est grisé.
3. Onglet D4 : cliquer la note 4 sur AV-D4-03. Le score de la ligne passe à 100 (vert), le score D4 et le score global augmentent aussitôt. Remettre la note 1.
4. Onglet D1 : taper 120 dans AV-D1-02 puis Tab : message « la valeur doit être comprise entre 0 et 100 % », rien n'est enregistré.
5. Onglet D2 : CSAT, NPS et CES affichent « auto » et « QR Code · 50 réponse(s) ».
6. Non-conformités : « Créer une action » sur AV-D1-05, AV-D2-04, AV-D4-01 et AV-D4-03 (responsable Responsable d'action, échéance dans un mois). « Recommandation » sur AV-D5-01. Le bloc des points bloquants disparaît.
7. « Passer l'évaluation en revue » : bandeau sur « En revue », la grille n'est plus modifiable. « Demander des corrections » : retour à « Ouverte ».
8. Repasser en revue, puis « Valider et clôturer » et confirmer : état « Clôturée », mention « résultats figés ». Dans Référentiel, passer le seuil d'AV-D1-01 à 85 : la fiche clôturée affiche toujours Conforme. Remettre 55.
9. Évaluation terrain → « Nouvelle évaluation » → Décembre 2026 : le brouillon est créé, mais « Ouvrir l'évaluation » répond que la période n'a pas commencé. « Supprimer le brouillon ».
10. Se connecter en manager : le menu n'affiche pas « Évaluation terrain » et `/evaluations/1` renvoie au tableau de bord.

Pour revenir à l'évaluation de démonstration ouverte après le test 8 : `php artisan migrate:fresh --seed`.
