# CXENTRIX237 — Analyse du projet

> Sources : *Cahier des charges CXENTRIX237 V1.0* (12/11/2026) et *Dossier de modélisation UML/Merise V1.0* (09/11/2026).
> Ce document résume les points essentiels à retenir pour le développement de la **plateforme web (lot 2)**.

---

## 1. Le projet en une phrase

Une plateforme web multi-clients, aux couleurs de CXENTRIX237, qui **mesure** la performance et l'expérience client d'un site (ex. salon VIP DOUALAIR SA), **calcule** un score global sur 100 à partir de 5 dimensions pondérées, **détecte** les non-conformités et **pilote** les actions correctives jusqu'à leur clôture, avec collecte des avis clients par QR Code et rapports PDF de direction.

Le lot 1 (pilote Excel / Looker Studio / Google Forms) n'est pas du développement logiciel : on développe ici le **lot 2**, en reprenant la même logique de calcul pour pouvoir migrer les données du pilote.

## 2. Architecture

### 2.1 Architecture logique (3 couches : frontend React séparé + API Laravel)

```
┌────────────── Couche présentation : projet cxentrix237-front ─────────┐
│  Formulaire QR mobile   │   Back-office admin   │  Tableau de bord   │
│  (public, sans compte)  │ (React + Tailwind)    │ (React + Chart.js) │
└──────────────────────────────────┬───────────────────────────────────┘
                                   │  JSON — /api/v1/… (jeton Sanctum)
┌──────────────────────── Couche application (Laravel) ────────────────┐
│  Contrôleurs API → Middleware Auth + cloisonnement client            │
│  Services : ScoreCalculator (moteur de calcul) · SatisfactionService │
│             ActionPlanService · RapportService                       │
│  Policies / Gates (droits par rôle) · Planificateur (tâches du jour) │
└──────────────────────────────────┬───────────────────────────────────┘
┌──────────────────────── Couche données ──────────────────────────────┐
│  Modèles Eloquent → MySQL 8        │   storage/ (logos, PDF)         │
└──────────────────────────────────────────────────────────────────────┘
        Services externes : SMTP (Brevo) — génération PDF (DomPDF)
```

### 2.2 Stack technique retenue

| Composant | Choix | Raison |
|---|---|---|
| Back-end | **Laravel 13** (PHP 8.4) | Imposé par le CDC, compétence du maître d'œuvre |
| Base de données | **MySQL 8** (local : WAMP MySQL 9.1) | Imposé par le CDC/MLD |
| Front-end | **React 19 + Vite 8 + Tailwind CSS 4**, projet séparé `../cxentrix237-front` | Le CDC laisse le choix Blade/Livewire ou React ; React retenu (décision du 19/11/2026) |
| API | REST JSON versionnée `/api/v1`, authentification **Laravel Sanctum** (jetons) | Le frontend React est un client séparé |
| Graphiques | Chart.js | Imposé |
| PDF | DomPDF (barryvdh/laravel-dompdf) | Imposé |
| QR Codes | Bibliothèque PHP (endroid ou simple-qrcode) | Imposé |
| Export Excel | Laravel Excel / OpenSpout | F17 |
| Tests | PHPUnit (base SQLite en mémoire) | Rapide, isolé de la base de dev |

### 2.3 Correspondance modèle ↔ code (dossier de modélisation §9.3)

| Élément du modèle | Réalisation Laravel |
|---|---|
| Classes métier | `app/Models` (Client, Site, Evaluation…) |
| Associations | `hasMany`, `belongsTo`, `belongsToMany` (pivots : souscription, ponderation) |
| Énumérations | Enums PHP dans `app/Enums` |
| Moteur de calcul | `app/Services/ScoreCalculator` |
| Droits par rôle | Policies + Gates + middleware de cloisonnement client |
| Tables MLD | Migrations `database/migrations` |
| Tâches automatiques | Planificateur Laravel (« En retard », rappels) |
| Rapports PDF | Vue Blade + DomPDF (généré côté serveur) |
| Écrans | Composants React dans `cxentrix237-front/src`, données via l'API |

## 3. Base de données (MLD — 18 tables)

Nommage conforme au dossier : tables en `snake_case` français, clés `id_<table>`.

| Table | Rôle | Clés étrangères |
|---|---|---|
| `client` | Entreprise cliente de RTA | — |
| `site` | Lieu évalué (salon VIP…) | client |
| `point_contact` | Point de collecte QR (code_qr unique) | site |
| `utilisateur` | Compte + rôle + verrouillage (5 échecs → 15 min) | client (NULL pour RTA) |
| `module` | Déclinaison sectorielle (AVIATION…) | — |
| `souscription` | Module activé pour un client (PK composée) | client, module |
| `dimension` | D1 à D5 + poids par défaut | — |
| `ponderation` | Poids d'une dimension dans un module (Σ = 100) | module, dimension |
| `indicateur` | Mesure élémentaire : type, sens, objectif, seuil, poids | module, dimension |
| `periode` | Mois / année / trimestre | — |
| `evaluation` | Campagne d'un site sur un mois (UNIQUE site+période) | site, periode, utilisateur |
| `mesure` | Valeur/note/N/A + score + statut d'un indicateur (PK composée) | evaluation, indicateur |
| `score_dimension` | Score figé d'une dimension (PK composée) | evaluation, dimension |
| `reponse_client` | Réponse QR (CSAT 1-5, NPS 0-10, CES 1-7) | point_contact |
| `observation` | Constat / point fort / recommandation | evaluation, indicateur (NULL) |
| `action_corrective` | Action du plan d'action | evaluation, indicateur (NULL), utilisateur |
| `historique_action` | Trace de chaque changement de statut | action_corrective |
| `rapport` | Rapport PDF généré | evaluation |

### Ajouts techniques proposés (non contradictoires avec le MLD)

Pour respecter les exigences du CDC qui ne figurent pas dans le MLD :

| Ajout | Justification (CDC) |
|---|---|
| `created_at` / `updated_at` sur les tables d'entités | Traçabilité « date de chaque saisie » (§6.5) |
| `mesure.id_saisi_par` | Traçabilité « auteur de chaque saisie » (§6.5) |
| `historique_action.id_utilisateur` | Savoir **qui** a changé le statut (§10.5) |
| `reponse_client.ecartee`, `motif_ecart`, `id_ecartee_par`, `date_ecart` | Écarter une réponse abusive « avec traçabilité » (§7.6) |
| `rapport.id_utilisateur` | Auteur du rapport (séquence 4.5) |
| `indicateur.cle_satisfaction` (CSAT/NPS/CES) | Alimenter automatiquement D2 depuis les QR (F11) |
| `indicateur.actif`, `indicateur.ordre` | Désactiver/ordonner un indicateur sans le supprimer (historique) |
| `utilisateur.remember_token` | Fonction « se souvenir de moi » de Laravel |
| `action_corrective.id_createur`, `motif` | Qui a créé l'action ; motif d'annulation/contrôle négatif |

## 4. Énumérations

| Enum | Valeurs |
|---|---|
| `Role` | SUPER_ADMIN, CONSULTANT, MANAGER, DIRECTION, RESPONSABLE_ACTION |
| `TypeIndicateur` | NOTE_0_4, TAUX, DELAI, SATISFACTION |
| `SensIndicateur` | NORMAL, INVERSE |
| `Statut` | EXCELLENCE (vert), CONFORME (bleu), A_SURVEILLER (orange), NON_CONFORME (rouge) |
| `StatutEvaluation` | BROUILLON → OUVERTE ⇄ EN_REVUE → CLOTUREE → ARCHIVEE |
| `StatutAction` | A_FAIRE, EN_COURS, REALISEE, VERIFIEE, EN_RETARD, ANNULEE |
| `Priorite` | HAUTE, MOYENNE, BASSE |
| `TypeObservation` | CONSTAT, POINT_FORT, RECOMMANDATION |

## 5. Règles de gestion clés (moteur de calcul)

| Règle | Formule |
|---|---|
| CSAT | (réponses 4 ou 5 ÷ total) × 100 |
| NPS | % promoteurs (9-10) − % détracteurs (0-6) → [−100 ; +100] |
| NPS normalisé | (NPS + 100) ÷ 2 |
| CES | (réponses 5, 6 ou 7 ÷ total) × 100 |
| Note 0-4 | score = note × 25 ; N/A exclu du calcul |
| Taux normal | score = min(100, valeur ÷ objectif × 100) |
| Indicateur inversé | score = min(100, objectif ÷ valeur × 100) |
| Score dimension | moyenne pondérée (poids de l'indicateur) des indicateurs non N/A |
| Score global | Σ (score dimension × poids dimension) — poids : 25/25/20/20/10 |
| D5 | (actions clôturées dans les délais ÷ actions arrivées à échéance) × 100 |
| Statut | < seuil → Non conforme ; < 70 → À surveiller ; < 85 → Conforme ; sinon Excellence |
| Échantillon | < 30 réponses/mois → CSAT/NPS/CES marqués « échantillon insuffisant » |
| Historisation | évaluation CLOTUREE = figée, plus jamais recalculée |

## 6. Fonctionnalités (MoSCoW lot 2) et étape de réalisation

| Réf. | Fonctionnalité | Priorité | Étape |
|---|---|---|---|
| F01 | Accueil : score global /100 + statut couleur | M | 7 |
| F02 | Saisie des indicateurs + calculs automatiques | M | 3 + 5 |
| F03 | Objectifs et seuils paramétrables | M | 4 |
| F04 | Visualisation par dimension | M | 7 |
| F05 | Graphiques et comparaisons | M | 7 |
| F06 | Comparaison mensuelle / trimestrielle | M | 7 |
| F07 | Détection automatique des non-conformités | M | 3 + 5 |
| F08 | Observations et recommandations | M | 5 |
| F09 | Plan d'action correctif | M | 8 |
| F10 | Collecte des avis par QR Code | M | 6 |
| F11 | Intégration automatique des questionnaires | M | 6 |
| F12 | Rapports de direction PDF | M | 9 |
| F13 | Multi-clients et multi-sites | M | 1 + 4 |
| F14 | Utilisateurs et rôles | M | 2 + 4 |
| F15 | Catalogue de modules sectoriels | M | 1 + 4 |
| F16 | Alertes e-mail | S | 10 |
| F17 | Export Excel | S | 9 |
| F18 | Benchmark anonymisé | C | hors V2.0 initiale |
| F19 | Interface FR/EN | C | hors V2.0 initiale (textes centralisés pour la préparer) |

## 7. Étapes de développement

Chaque étape se termine par : tests automatisés de mon côté, une fiche de documentation dans `docs/`, et une liste de tests manuels pour toi.

| Étape | Contenu | Livrable testable |
|---|---|---|
| **1** | Socle : projet Laravel, base MySQL, **18 tables**, enums, modèles Eloquent + relations, données de référence (5 dimensions, 5 modules, pondérations, référentiel Aviation, démo DOUALAIR) | `php artisan migrate --seed`, tables visibles dans phpMyAdmin, tests des relations et contraintes |
| **2** | Authentification (UC01 : verrouillage 5 échecs/15 min, compte inactif), charte graphique (layout, logo, couleurs), rôles et cloisonnement client | Connexion avec chaque rôle, menu adapté |
| **3** | Moteur de calcul `ScoreCalculator` (CSAT, NPS, CES, notes, taux, inversés, dimensions, global, statuts, échantillon) | Tests unitaires R1 et R2 (jeu de 50 réponses) |
| **4** | Administration : clients, sites, points de contact, utilisateurs, modules/souscriptions, indicateurs, pondérations (Σ=100), seuils | CRUD complets dans le back-office |
| **5** | Évaluations : cycle de vie (Brouillon → Clôturée), grille de saisie, calcul en direct, non-conformités, observations, clôture et historisation | Scénario UC06 de bout en bout |
| **6** | Collecte QR : génération QR, formulaire mobile public, consentement, anti-doublon, échantillon, écart des réponses abusives | R4 et R8 sur smartphone |
| **7** | Tableaux de bord : accueil, dimension, satisfaction, comparaisons mois/trimestre/sites (Chart.js) | R5 (3 mois fictifs) |
| **8** | Plan d'action : création, statuts, historique, vérification consultant, « En retard » automatique, calcul D5 | R6 de bout en bout |
| **9** | Rapports PDF de direction + export Excel | R7 (revue visuelle) |
| **10** | Alertes e-mail, journal, durcissement sécurité, recette finale R1→R9 | PV de recette |

## 8. Points ouverts qui influencent le code

Ces points sont à trancher par RTA ; je pars sur l'hypothèse indiquée, facilement modifiable.

| Point | Hypothèse retenue |
|---|---|
| Score d'un indicateur SATISFACTION (CSAT/CES) | Traité comme un taux : min(100, valeur ÷ objectif × 100) |
| Score du NPS | NPS normalisé (NPS + 100) ÷ 2, comparé à l'objectif normalisé (40 → 70) |
| Score D5 | Taux brut (actions clôturées dans les délais ÷ actions échues × 100), conformément au §7.3 du CDC |
| D5 sans action échue | Dimension exclue du calcul et poids redistribué (pas de pénalité injuste) |
| Indicateurs personnalisés par client | Référentiel unique par module (MLD actuel) |
| Durée d'archivage | 24 mois (passage CLOTUREE → ARCHIVEE) |
| Langue | Français uniquement, textes regroupés pour faciliter l'anglais plus tard |
