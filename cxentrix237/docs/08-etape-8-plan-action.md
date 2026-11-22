# Étape 8 — Plan d'action

Couvre F09 (plan d'action correctif), l'UC10, le CDC §7.5, l'écran 5 du CDC §8.2 et le cycle de vie d'une action (dossier de modélisation, figure 13). Recette **R6** : créer, suivre et clôturer une action.

## Cycle de vie d'une action

| Transition | De | Vers | Qui | Exige |
|---|---|---|---|---|
| Démarrer | À faire | En cours | Responsable de l'action, manager du client, RTA | — |
| Déclarer réalisée | En cours, En retard | Réalisée | idem | **Preuve** de réalisation (texte) |
| Nouvelle échéance | En retard | En cours | idem | Nouvelle date (pas dans le passé), raison facultative |
| Vérifier | Réalisée | **Vérifiée** (clôturée) | **Consultant RTA seulement** | — ; la date de vérification devient `date_cloture` |
| Contrôle négatif | Réalisée | En cours | Consultant RTA | Motif |
| Annuler | À faire, En cours, En retard | Annulée | Consultant RTA | Motif (conservé dans `motif`) |
| *Automatique* | À faire, En cours | En retard | Tâche quotidienne à 0 h 30 (`cxentrix:actions-en-retard`) | Échéance dépassée |

- Vérifiée et Annulée sont des états finaux : l'action ne peut plus être modifiée.
- **Historique** : chaque création, transition et modification est tracée avec la date, l'auteur (ou « Système » pour le passage automatique) et le commentaire. Une modification résume les changements, par exemple « priorité Haute → Moyenne ; échéance 30/11/2026 → 10/12/2026 ».
- **D5** : après chaque changement, l'évaluation **ouverte** du mois d'échéance est recalculée, ainsi que celle de l'ancienne échéance en cas de report. Une action vérifiée au plus tard à son échéance compte « dans les délais ». Une action annulée ne compte plus parmi les actions échues.

## Droits

| Rôle | Voit | Crée / modifie | Fait avancer | Vérifie, refuse, annule |
|---|---|---|---|---|
| Super administrateur, consultant | Toutes les actions | Oui | Oui | **Oui** |
| Manager | Toutes les actions de son entreprise | Oui | Oui | Non |
| Responsable d'action | **Seulement les siennes** | Non | Les siennes | Non |
| Direction | — (pas d'accès au plan d'action) | — | — | — |

Il y a deux nouveaux droits :
- `gerer_plan_action` : consultant, super administrateur et manager ;
- `verifier_actions` : personnel RTA uniquement.

## Écran « Plan d'action » (`/plan-action`)

- Tuiles d'avancement : à faire, en cours, en retard, réalisées (à vérifier), vérifiées, et le taux d'actions vérifiées. Un clic sur une tuile filtre la liste.
- Filtres : site, statut (dont « non clôturées »), responsable, échéance (dépassée, sous 7 jours, sous 30 jours).
- Liste : les actions ouvertes en premier, par échéance ; une échéance dépassée s'affiche en rouge. Le bouton « Traiter » apparaît quand l'utilisateur peut faire avancer l'action.
- **Fiche d'une action** : informations, boutons des seules transitions permises à l'utilisateur, saisie de la preuve ou du motif, « Modifier », et historique en frise.
- « Nouvelle action » (RTA, manager) : évaluation d'origine (publiée), indicateur concerné, description, responsable, échéance, priorité.

Les actions créées depuis la fiche d'évaluation (étape 5) passent par le même service et ont le même historique.

## API `/api/v1` (permission `voir_plan_action`)

| Méthode | Route | Rôle |
|---|---|---|
| GET | `/clients/{id}/actions` | `?site=&statut=&responsable=&echeance=&page=`. La réponse ajoute `avancement`, ainsi que les listes `responsables`, `indicateurs` et `evaluations` pour les formulaires |
| POST | `/actions` | Créer (`id_evaluation` d'une évaluation publiée) |
| GET | `/actions/{id}` | Fiche avec `transitions` permises, `modifiable` et `historique` |
| PUT | `/actions/{id}` | Modifier (description, priorité, responsable, échéance, indicateur) |
| POST | `/actions/{id}/statut` | `{ transition, commentaire, echeance }` ; 403 si non habilité, 409 si impossible depuis le statut actuel |

## Données de démonstration

`DemoHistoriqueActionsSeeder` donne un historique plausible aux 19 actions de démonstration : création, démarrage, réalisation, vérification, retard et annulation. Il ne complète que les actions sans historique et peut être relancé sans doublon. Il a été exécuté sur la base de développement : 69 lignes.

## Points à valider avec RTA

- La **preuve** est un texte. Faut-il pouvoir joindre une photo ou un document (stockage à prévoir) ?
- « Dans les délais » se mesure à la date de **vérification** par le consultant, pas à la date de réalisation déclarée.
- L'annulation est permise depuis « En cours » et « En retard », et pas seulement depuis « À faire » comme sur la figure 13.
- Le manager peut faire avancer une action à la place du responsable.
- L'e-mail au responsable à la création (UC10, étape 2) arrive à l'étape 10.

## Tests automatisés

`$env:XDEBUG_MODE='off'; php artisan test --compact` : 178 tests, dont 10 pour l'étape 8, et la matrice des droits mise à jour :
- R6 de bout en bout : manager, puis responsable, puis consultant ;
- contrôle négatif et annulation ;
- passage automatique « En retard » et nouvelle échéance ;
- D5 recalculé (60 → 75 quand l'action échue est annulée) ;
- liste, filtres et avancement ;
- un responsable ne voit que ses actions ;
- droits et cloisonnement ;
- validation et traçage des modifications ;
- historique de démonstration sans doublon.

## Tests manuels

1. `manager@doualair.test` : Plan d'action. Tuiles 1 à faire, 1 en retard, 16 vérifiées ; « Mettre en place un registre des réclamations » apparaît en tête, échéance en rouge.
2. « Nouvelle action » : évaluation octobre 2026, indicateur AV-D1-05, responsable « Responsable d'action », échéance dans 2 semaines. La fiche s'ouvre sur « À faire » avec un historique « Création ».
3. `responsable@doualair.test` (fenêtre privée) : il ne voit que ses actions. « Traiter » puis « Démarrer », puis « Déclarer réalisée » sans texte (refus), puis avec une preuve.
4. `consultant@cxentrix237.test` : « Contrôle négatif » avec motif → En cours. Faire réaliser à nouveau, puis « Vérifier » : statut Vérifiée et date de vérification affichée.
5. Toujours en consultant, sur l'action en retard : « Annuler » avec motif. Puis, dans Évaluation terrain → octobre, la dimension D5 passe de 60 à 75.
6. Le manager ouvre une action et clique « Modifier » : changement de priorité et d'échéance, résumé dans l'historique. Il ne voit ni « Vérifier » ni « Annuler ».
7. `direction@doualair.test` : pas d'entrée « Plan d'action » dans le menu.
8. `php artisan cxentrix:actions-en-retard` : « 0 action(s) » aujourd'hui. L'action « Réduire le délai… » (échéance 30/11/2026) passera « En retard » le 1er décembre.

Pour revenir aux données de démonstration après ces essais : `php artisan migrate:fresh --seed`.
