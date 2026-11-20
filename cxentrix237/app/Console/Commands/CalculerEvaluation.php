<?php

namespace App\Console\Commands;

use App\Enums\Statut;
use App\Models\Evaluation;
use App\Services\CalculEvaluationService;
use DomainException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('cxentrix:calculer {evaluation : Identifiant de l\'évaluation (id_evaluation)}')]
#[Description('Calcule et enregistre les scores d\'une évaluation, puis affiche le détail du calcul')]
class CalculerEvaluation extends Command
{
    public function handle(CalculEvaluationService $calcul): int
    {
        $evaluation = Evaluation::with(['site.client', 'periode'])->find($this->argument('evaluation'));

        if ($evaluation === null) {
            $this->error('Évaluation introuvable.');

            return self::FAILURE;
        }

        try {
            $resultat = $calcul->calculer($evaluation);
        } catch (DomainException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("{$evaluation->site->client->raison_sociale} — {$evaluation->site->nom_site} — {$evaluation->periode->libelle()}");

        $this->table(
            ['Code', 'Indicateur', 'Valeur / note', 'Score', 'Statut'],
            collect($resultat['indicateurs'])->map(fn (array $ligne, string $code): array => [
                $code,
                mb_strimwidth($ligne['libelle'], 0, 50, '…'),
                $ligne['note'] ?? $this->nombre($ligne['valeur']),
                $this->nombre($ligne['score']),
                $this->statut($ligne['statut']),
            ])->values()->all(),
        );

        $this->table(
            ['Dimension', 'Poids', 'Score', 'Statut'],
            collect($resultat['dimensions'])->map(fn (array $dimension, string $code): array => [
                "{$code} — {$dimension['libelle']}",
                $this->nombre($dimension['poids']).' %',
                $this->nombre($dimension['score']),
                $this->statut($dimension['statut']),
            ])->values()->all(),
        );

        $this->table(
            ['Satisfaction', 'Valeur', 'Réponses', 'Échantillon'],
            collect($resultat['satisfaction'])->map(fn (array $indicateur, string $cle): array => [
                $cle,
                $this->nombre($indicateur['valeur']),
                $indicateur['reponses'],
                $indicateur['echantillon_suffisant'] ? 'suffisant' : 'insuffisant',
            ])->values()->all(),
        );

        $this->line("Actions arrivées à échéance : {$resultat['actions']['echues']} — vérifiées dans les délais : {$resultat['actions']['dans_les_delais']}");
        $this->newLine();
        $this->info('Score global : '.$this->nombre($resultat['score_global']).' / 100 — '.$this->statut($resultat['statut_global']));

        return self::SUCCESS;
    }

    private function nombre(?float $nombre): string
    {
        return $nombre === null ? '—' : number_format($nombre, 2, ',', ' ');
    }

    private function statut(?Statut $statut): string
    {
        return $statut === null ? 'exclu' : $statut->libelle();
    }
}
