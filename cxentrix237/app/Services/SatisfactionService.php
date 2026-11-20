<?php

namespace App\Services;

use App\Enums\CleSatisfaction;
use App\Models\Periode;
use App\Models\ReponseClient;
use App\Models\Site;

/**
 * Indicateurs de satisfaction (CSAT, NPS, CES) d'un site sur un mois, calculés à partir des
 * réponses QR retenues (hors réponses écartées par l'administrateur).
 */
class SatisfactionService
{
    public function __construct(private ScoreCalculator $calculateur) {}

    /**
     * @return array<string, array{valeur: ?float, reponses: int, echantillon_suffisant: bool}>
     *                                                                                          Clés : CSAT, NPS, CES.
     */
    public function resume(Site $site, Periode $periode): array
    {
        $reponses = ReponseClient::retenues()
            ->whereIn('id_point', $site->pointsContact()->select('id_point'))
            ->whereBetween('date_reponse', [$periode->debut(), $periode->fin()])
            ->get(['csat', 'nps', 'ces']);

        $minimum = (int) config('cxentrix.calcul.echantillon_minimum');
        $resume = [];

        foreach (CleSatisfaction::cases() as $cle) {
            $colonne = strtolower($cle->value);
            $notes = $reponses->pluck($colonne)->filter(fn (?int $note): bool => $note !== null)->values()->all();

            $resume[$cle->value] = [
                'valeur' => match ($cle) {
                    CleSatisfaction::Csat => $this->calculateur->csat($notes),
                    CleSatisfaction::Nps => $this->calculateur->nps($notes),
                    CleSatisfaction::Ces => $this->calculateur->ces($notes),
                },
                'reponses' => count($notes),
                'echantillon_suffisant' => count($notes) >= $minimum,
            ];
        }

        return $resume;
    }
}
