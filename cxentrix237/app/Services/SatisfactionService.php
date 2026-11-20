<?php

namespace App\Services;

use App\Enums\CleSatisfaction;
use App\Models\Periode;
use App\Models\ReponseClient;
use App\Models\Site;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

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
        return $this->resumeDe($this->reponsesDuMois($site, $periode->debut(), $periode->fin())->get(['csat', 'nps', 'ces']));
    }

    /**
     * Détail du mois pour l'écran « Satisfaction client » (maquette 04) : répartitions des notes,
     * résultats par point de contact et commentaires classés par tonalité.
     *
     * @return array<string, mixed>
     */
    public function detail(Site $site, Periode $periode): array
    {
        $points = $site->pointsContact()->orderBy('libelle')->get();
        $reponses = $this->reponsesDuMois($site, $periode->debut(), $periode->fin())
            ->orderByDesc('date_reponse')
            ->orderByDesc('id_reponse')
            ->get();
        $nps = $reponses->pluck('nps')->filter(fn (?int $note): bool => $note !== null);
        $commentaires = $reponses->filter(fn (ReponseClient $reponse): bool => filled($reponse->commentaire));

        return [
            'resume' => $this->resumeDe($reponses),
            'repartition_nps' => [
                'promoteurs' => $nps->filter(fn (int $note): bool => $note >= 9)->count(),
                'passifs' => $nps->filter(fn (int $note): bool => $note >= 7 && $note <= 8)->count(),
                'detracteurs' => $nps->filter(fn (int $note): bool => $note <= 6)->count(),
            ],
            'repartition_csat' => $this->repartition($reponses->pluck('csat'), 1, 5),
            'repartition_ces' => $this->repartition($reponses->pluck('ces'), 1, 7),
            'par_point' => $points->map(fn ($point): array => [
                'id' => $point->id_point,
                'libelle' => $point->libelle,
                ...$this->resumeDe($reponses->where('id_point', $point->id_point)),
            ])->values()->all(),
            'tonalites' => [
                'positif' => $commentaires->filter(fn (ReponseClient $r): bool => $this->tonalite($r) === 'positif')->count(),
                'neutre' => $commentaires->filter(fn (ReponseClient $r): bool => $this->tonalite($r) === 'neutre')->count(),
                'negatif' => $commentaires->filter(fn (ReponseClient $r): bool => $this->tonalite($r) === 'negatif')->count(),
            ],
            'commentaires' => $commentaires->take(50)->map(fn (ReponseClient $reponse): array => [
                'id' => $reponse->id_reponse,
                'date' => $reponse->date_reponse->toIso8601String(),
                'point' => $points->firstWhere('id_point', $reponse->id_point)?->libelle,
                'csat' => $reponse->csat,
                'nps' => $reponse->nps,
                'tonalite' => $this->tonalite($reponse),
                'texte' => $reponse->commentaire,
            ])->values()->all(),
        ];
    }

    /**
     * CSAT, NPS et CES des « nombre » derniers mois jusqu'à la période incluse, en une requête.
     *
     * @return list<array{annee: int, mois: int, libelle: string, CSAT: ?float, NPS: ?float, CES: ?float, reponses: int}>
     */
    public function evolution(Site $site, Periode $periode, int $nombre = 6): array
    {
        $premier = $periode->debut()->subMonthsNoOverflow($nombre - 1);
        $reponses = $this->reponsesDuMois($site, $premier, $periode->fin())->get(['csat', 'nps', 'ces', 'date_reponse'])
            ->groupBy(fn (ReponseClient $reponse): string => $reponse->date_reponse->format('Y-m'));

        return collect(range(0, $nombre - 1))->map(function (int $decalage) use ($premier, $reponses): array {
            $mois = $premier->addMonthsNoOverflow($decalage);
            $resume = $this->resumeDe($reponses->get($mois->format('Y-m'), collect()));

            return [
                'annee' => $mois->year,
                'mois' => $mois->month,
                'libelle' => ucfirst($mois->locale('fr')->translatedFormat('M Y')),
                'CSAT' => $resume['CSAT']['valeur'],
                'NPS' => $resume['NPS']['valeur'],
                'CES' => $resume['CES']['valeur'],
                'reponses' => max(array_column($resume, 'reponses')),
            ];
        })->all();
    }

    /**
     * Positif : NPS 9-10 ; neutre : 7-8 ; négatif : 0-6. Sans NPS, le CSAT tranche (4-5, 3, 1-2).
     */
    public function tonalite(ReponseClient $reponse): string
    {
        if ($reponse->nps !== null) {
            return $reponse->nps >= 9 ? 'positif' : ($reponse->nps >= 7 ? 'neutre' : 'negatif');
        }

        return $reponse->csat >= 4 ? 'positif' : ($reponse->csat === 3 ? 'neutre' : 'negatif');
    }

    /**
     * @return Builder<ReponseClient>
     */
    private function reponsesDuMois(Site $site, CarbonImmutable $debut, CarbonImmutable $fin): Builder
    {
        return ReponseClient::retenues()
            ->whereIn('id_point', $site->pointsContact()->select('id_point'))
            ->whereBetween('date_reponse', [$debut, $fin]);
    }

    /**
     * @param  Collection<int, ReponseClient>  $reponses
     * @return array<string, array{valeur: ?float, reponses: int, echantillon_suffisant: bool}>
     */
    private function resumeDe(Collection $reponses): array
    {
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

    /**
     * @param  Collection<int, ?int>  $notes
     * @return array<int, int> nombre de réponses par note
     */
    private function repartition(Collection $notes, int $min, int $max): array
    {
        $comptes = $notes->filter(fn (?int $note): bool => $note !== null)->countBy()->all();

        return collect(range($min, $max))->mapWithKeys(fn (int $note): array => [$note => $comptes[$note] ?? 0])->all();
    }
}
