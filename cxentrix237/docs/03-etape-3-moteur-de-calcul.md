# Étape 3 — Moteur de calcul

## Ce qui est livré

| Élément | Emplacement |
|---|---|
| Formules du CDC chapitre 7 (sans base de données) | `app/Services/ScoreCalculator.php` |
| CSAT, NPS, CES d'un site sur un mois à partir des réponses QR retenues, contrôle d'échantillon | `app/Services/SatisfactionService.php` |
| Calcul complet d'une évaluation et enregistrement (mesure, score_dimension, evaluation.score_global) | `app/Services/CalculEvaluationService.php` |
| Commande de contrôle : `php artisan cxentrix:calculer {id_evaluation}` | `app/Console/Commands/CalculerEvaluation.php` |
| Seuils et taille minimale d'échantillon | `config/cxentrix.php` → `calcul` |
| Évaluation de démonstration DOUALAIR, octobre 2026, calculée à la main | `database/seeders/DemoEvaluationSeeder.php` |

## Règles appliquées (dossier de modélisation, figure 12)

| Élément | Règle |
|---|---|
| N/A ou non saisi | Exclu du calcul |
| Note 0-4 | note × 25 |
| Taux, délai, satisfaction (sens normal) | min(100, valeur ÷ objectif × 100) |
| Sens inversé (délai, réclamations) | min(100, objectif ÷ valeur × 100) ; valeur 0 → 100 |
| CSAT | réponses 4 ou 5 ÷ total × 100 |
| NPS | % promoteurs (9-10) − % détracteurs (0-6) |
| Score du NPS | NPS et objectif normalisés par (x + 100) ÷ 2, puis rapport : +30 pour +40 → 65 ÷ 70 → 92,86 |
| CES | réponses 5, 6 ou 7 ÷ total × 100 |
| Statut | score < seuil de l'indicateur → Non conforme ; < 70 → À surveiller ; < 85 → Conforme ; sinon Excellence. Seuil de 55 pour les dimensions et le score global |
| Score de dimension | Moyenne des indicateurs non exclus, pondérée par leur poids |
| Score global | Σ (score de dimension × poids) ; une dimension sans score est exclue et son poids redistribué |
| D5 | Taux brut : actions vérifiées au plus tard à l'échéance ÷ actions arrivées à échéance dans le mois (hors annulées, échéance passée) |
| Échantillon | Moins de 30 réponses dans le mois → « échantillon insuffisant » (la valeur reste calculée) |
| Arrondi | 2 décimales à chaque niveau, pour que le statut corresponde toujours au score affiché |
| Évaluation clôturée ou archivée | Figée : le calcul est refusé |

Sources des valeurs : les saisies du consultant ; pour CSAT, NPS et CES les réponses QR du mois (hors réponses écartées), ou à défaut la valeur saisie ; pour D5 le plan d'action.

## Jeu de recette (calcul manuel)

Salon VIP DOUALAIR, octobre 2026. Recalcul : `php artisan cxentrix:calculer 1`.

| Dimension | Calcul | Score | Statut |
|---|---|---|---|
| D1 | (80 + 96,84 + 100 + 91,84 + 50) ÷ 5 | 83,74 | Conforme |
| D2 | (82,35 + 92,86 + 87,50 + 50) ÷ 4 | 78,18 | Conforme |
| D3 | (75 + 100 + 100) ÷ 3 (D3-04 N/A) | 91,67 | Excellence |
| D4 | (50 + 75 + 25) ÷ 3 | 50,00 | Non conforme |
| D5 | 3 actions à temps ÷ 5 échues | 60,00 | À surveiller |
| **Global** | (83,74×25 + 78,18×25 + 91,67×20 + 50×20 + 60×10) ÷ 100 | **74,81** | **Conforme** |

50 réponses QR retenues : CSAT 70 %, NPS +30, CES 70 %. Une réponse écartée et une réponse de novembre sont ignorées.

## Points à valider par RTA

1. Score D5 = taux brut (CDC §7.3) plutôt que comparé à l'objectif de 80 %.
2. Un client doit avoir un seul module actif pour être évalué (l'évaluation ne mémorise pas le module).
3. Une action compte comme « clôturée dans les délais » si elle est **vérifiée** avec une date de clôture au plus tard à l'échéance.

## Tests automatisés

`php artisan test --compact` : tests unitaires des formules (R2 avec le jeu de 50 réponses, plages de statut, cas limites) et tests de l'évaluation complète (R1).

## Tests manuels

1. `php artisan migrate:fresh --seed`, puis `php artisan cxentrix:calculer 1` : les tableaux affichés correspondent au tableau ci-dessus.
2. Refaire le calcul dans Excel à partir des valeurs saisies (table `mesure`) : mêmes résultats.
3. Dans phpMyAdmin, passer la valeur de AV-D1-05 de 45 à 90, relancer la commande : D1 = 93,74, score global = 77,31.
4. Passer le statut de l'évaluation à `CLOTUREE`, relancer : le calcul est refusé (« scores figés »).
