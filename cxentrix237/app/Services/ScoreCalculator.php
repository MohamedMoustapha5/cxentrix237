<?php

namespace App\Services;

use App\Enums\CleSatisfaction;
use App\Enums\SensIndicateur;
use App\Enums\Statut;
use App\Enums\TypeIndicateur;
use App\Models\Indicateur;
use DomainException;
use InvalidArgumentException;

/**
 * Formules de calcul CXENTRIX237 (CDC chapitre 7, dossier de modélisation figure 12).
 *
 * Classe sans accès à la base : chaque formule est testable isolément (recette R1 et R2).
 * Tous les scores sont sur 100 et arrondis à 2 décimales à chaque niveau, pour que le statut
 * affiché corresponde toujours au score affiché.
 */
class ScoreCalculator
{
    /**
     * CSAT = (réponses 4 ou 5 ÷ total des réponses) × 100. Null sans réponse.
     *
     * @param  iterable<int>  $notes  notes de 1 à 5
     */
    public function csat(iterable $notes): ?float
    {
        return $this->pourcentage($this->valider($notes, 1, 5, 'CSAT'), fn (int $note): bool => $note >= 4);
    }

    /**
     * NPS = % promoteurs (9-10) − % détracteurs (0-6), entre −100 et +100. Null sans réponse.
     *
     * @param  iterable<int>  $notes  notes de 0 à 10
     */
    public function nps(iterable $notes): ?float
    {
        $notes = $this->valider($notes, 0, 10, 'NPS');

        if ($notes === []) {
            return null;
        }

        $promoteurs = count(array_filter($notes, fn (int $note): bool => $note >= 9));
        $detracteurs = count(array_filter($notes, fn (int $note): bool => $note <= 6));

        return round(($promoteurs - $detracteurs) / count($notes) * 100, 2);
    }

    /**
     * NPS ramené sur 0-100 pour entrer dans le score global : (NPS + 100) ÷ 2.
     */
    public function npsNormalise(float $nps): float
    {
        return round(($nps + 100) / 2, 2);
    }

    /**
     * CES = (réponses 5, 6 ou 7 ÷ total des réponses) × 100. Null sans réponse.
     *
     * @param  iterable<int>  $notes  notes de 1 à 7
     */
    public function ces(iterable $notes): ?float
    {
        return $this->pourcentage($this->valider($notes, 1, 7, 'CES'), fn (int $note): bool => $note >= 5);
    }

    /**
     * Score sur 100 d'un indicateur, ou null s'il est exclu du calcul (N/A ou non saisi).
     *
     * - note 0-4 : note × 25 ;
     * - sens normal : min(100, valeur ÷ objectif × 100) ;
     * - sens inversé : min(100, objectif ÷ valeur × 100) ;
     * - NPS : valeur et objectif normalisés avant le rapport (objectif +40 → 70).
     *
     * @throws DomainException si l'indicateur n'a pas d'objectif
     */
    public function scoreIndicateur(Indicateur $indicateur, ?float $valeur, ?int $note, bool $nonApplicable = false): ?float
    {
        if ($nonApplicable) {
            return null;
        }

        if ($indicateur->type === TypeIndicateur::Note0A4) {
            if ($note === null) {
                return null;
            }
            if ($note < 0 || $note > 4) {
                throw new InvalidArgumentException("La note de l'indicateur {$indicateur->code} doit être comprise entre 0 et 4.");
            }

            return (float) ($note * 25);
        }

        if ($valeur === null) {
            return null;
        }

        if ($indicateur->objectif === null) {
            throw new DomainException("L'indicateur {$indicateur->code} n'a pas d'objectif : impossible de calculer son score.");
        }

        $objectif = (float) $indicateur->objectif;

        if ($indicateur->cle_satisfaction === CleSatisfaction::Nps) {
            $valeur = $this->npsNormalise($valeur);
            $objectif = $this->npsNormalise($objectif);
        }

        $score = $indicateur->sens === SensIndicateur::Inverse
            ? ($valeur <= 0 ? 100 : $objectif / $valeur * 100)
            : ($objectif <= 0 ? 100 : $valeur / $objectif * 100);

        return round(max(0, min(100, $score)), 2);
    }

    /**
     * Statut couleur d'un score : sous le seuil → non conforme ; < 70 → à surveiller ;
     * < 85 → conforme ; sinon excellence.
     */
    public function statut(float $score, ?float $seuil = null): Statut
    {
        $seuil ??= (float) config('cxentrix.calcul.seuil_non_conformite');

        return match (true) {
            $score < $seuil => Statut::NonConforme,
            $score < config('cxentrix.calcul.seuil_conforme') => Statut::ASurveiller,
            $score < config('cxentrix.calcul.seuil_excellence') => Statut::Conforme,
            default => Statut::Excellence,
        };
    }

    /**
     * Moyenne pondérée des scores non nuls. Null si tout est exclu.
     *
     * Sert au score d'une dimension (poids des indicateurs) et au score global (poids des
     * dimensions) : une dimension sans score est exclue et son poids redistribué.
     *
     * @param  list<array{score: ?float, poids: float}>  $elements
     */
    public function moyennePonderee(array $elements): ?float
    {
        $retenus = array_filter($elements, fn (array $element): bool => $element['score'] !== null && $element['poids'] > 0);
        $totalPoids = array_sum(array_column($retenus, 'poids'));

        if ($totalPoids <= 0) {
            return null;
        }

        $somme = array_sum(array_map(fn (array $element): float => $element['score'] * $element['poids'], $retenus));

        return round($somme / $totalPoids, 2);
    }

    /**
     * Dimension D5 : (actions clôturées dans les délais ÷ actions arrivées à échéance) × 100.
     * Null s'il n'y a aucune action échue (dimension exclue, poids redistribué).
     */
    public function tauxActionsDansLesDelais(int $actionsEchues, int $actionsDansLesDelais): ?float
    {
        if ($actionsEchues <= 0) {
            return null;
        }

        return round(min($actionsDansLesDelais, $actionsEchues) / $actionsEchues * 100, 2);
    }

    /**
     * @param  callable(int): bool  $estPositive
     * @param  list<int>  $notes
     */
    private function pourcentage(array $notes, callable $estPositive): ?float
    {
        if ($notes === []) {
            return null;
        }

        return round(count(array_filter($notes, $estPositive)) / count($notes) * 100, 2);
    }

    /**
     * @param  iterable<int|null>  $notes
     * @return list<int>
     */
    private function valider(iterable $notes, int $min, int $max, string $indicateur): array
    {
        $valides = [];

        foreach ($notes as $note) {
            if ($note === null) {
                continue;
            }
            if ($note < $min || $note > $max) {
                throw new InvalidArgumentException("Réponse {$indicateur} hors échelle ({$min} à {$max}) : {$note}.");
            }
            $valides[] = (int) $note;
        }

        return $valides;
    }
}
