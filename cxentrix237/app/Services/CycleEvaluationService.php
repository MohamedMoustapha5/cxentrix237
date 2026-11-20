<?php

namespace App\Services;

use App\Enums\Statut;
use App\Enums\StatutAction;
use App\Enums\StatutEvaluation;
use App\Enums\TypeIndicateur;
use App\Enums\TypeObservation;
use App\Exceptions\RegleMetierException;
use App\Models\Evaluation;
use App\Models\Indicateur;
use App\Models\Mesure;
use App\Models\Periode;
use App\Models\Site;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\DB;

/**
 * Cycle de vie d'une évaluation (dossier de modélisation, figure 15, et UC06) :
 * Brouillon → Ouverte ⇄ En revue → Clôturée → Archivée.
 *
 * Les scores sont recalculés à chaque passage ; à la clôture ils sont figés (CDC §10.3).
 * Avant la revue et la clôture, chaque indicateur doit être saisi, chaque non-conformité
 * porter une action corrective et chaque indicateur « à surveiller » une recommandation (CDC §7.4).
 */
class CycleEvaluationService
{
    public function __construct(private CalculEvaluationService $calcul) {}

    /**
     * @throws RegleMetierException si le client du site n'a pas exactement un module actif
     */
    public function creer(Site $site, Periode $periode, Utilisateur $consultant): Evaluation
    {
        $evaluation = new Evaluation([
            'id_site' => $site->id_site,
            'id_periode' => $periode->id_periode,
            'id_utilisateur' => $consultant->id_utilisateur,
        ]);

        $this->calcul->moduleEvalue($evaluation->setRelation('site', $site));
        $evaluation->save();

        return $evaluation;
    }

    public function ouvrir(Evaluation $evaluation): void
    {
        $this->exigerStatut($evaluation, StatutEvaluation::Brouillon, 'être ouverte');

        if ($evaluation->periode->debut()->isFuture()) {
            throw new RegleMetierException("La période {$evaluation->periode->libelle()} n'a pas encore commencé : l'évaluation ne peut pas être ouverte.");
        }

        DB::transaction(function () use ($evaluation): void {
            $evaluation->forceFill(['statut' => StatutEvaluation::Ouverte, 'date_ouverture' => today()])->save();
            $this->calcul->calculer($evaluation);
        });
    }

    /**
     * Recalcul à la demande, pour intégrer les nouvelles réponses QR et l'avancement du plan d'action.
     */
    public function recalculer(Evaluation $evaluation): void
    {
        $this->exigerStatut($evaluation, StatutEvaluation::Ouverte, 'être recalculée');
        $this->calcul->calculer($evaluation);
    }

    public function passerEnRevue(Evaluation $evaluation): void
    {
        $this->exigerStatut($evaluation, StatutEvaluation::Ouverte, 'passer en revue');

        DB::transaction(function () use ($evaluation): void {
            $this->calcul->calculer($evaluation);
            $this->exigerControlesSatisfaits($evaluation, "L'évaluation ne peut pas passer en revue");
            $evaluation->forceFill(['statut' => StatutEvaluation::EnRevue])->save();
        });
    }

    /**
     * UC06, scénario 7a : corrections demandées, retour à l'état « Ouverte ».
     */
    public function demanderCorrections(Evaluation $evaluation): void
    {
        $this->exigerStatut($evaluation, StatutEvaluation::EnRevue, 'être rouverte');
        $evaluation->forceFill(['statut' => StatutEvaluation::Ouverte])->save();
    }

    public function cloturer(Evaluation $evaluation): void
    {
        $this->exigerStatut($evaluation, StatutEvaluation::EnRevue, 'être clôturée');

        DB::transaction(function () use ($evaluation): void {
            $this->calcul->calculer($evaluation);
            $this->exigerControlesSatisfaits($evaluation, "L'évaluation ne peut pas être clôturée");
            $evaluation->forceFill(['statut' => StatutEvaluation::Cloturee, 'date_cloture' => today()])->save();
        });
    }

    public function supprimer(Evaluation $evaluation): void
    {
        $this->exigerStatut($evaluation, StatutEvaluation::Brouillon, 'être supprimée');
        $evaluation->delete();
    }

    /**
     * Points qui empêchent la revue ou la clôture, dans l'ordre de la grille.
     *
     * @return list<array{id_indicateur: int, code: string, besoin: string, message: string}>
     */
    public function controles(Evaluation $evaluation): array
    {
        $module = $this->calcul->moduleEvalue($evaluation);
        $indicateurs = $module->indicateurs()->actifs()->with('dimension')->orderBy('ordre')->get();
        $mesures = Mesure::where('id_evaluation', $evaluation->id_evaluation)->get()->keyBy('id_indicateur');
        $avecAction = $evaluation->actionsCorrectives()
            ->where('statut', '!=', StatutAction::Annulee)
            ->whereNotNull('id_indicateur')
            ->distinct()
            ->pluck('id_indicateur')
            ->map(fn ($id): int => (int) $id)
            ->all();
        $avecRecommandation = $evaluation->observations()
            ->where('type_obs', TypeObservation::Recommandation)
            ->whereNotNull('id_indicateur')
            ->distinct()
            ->pluck('id_indicateur')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $controles = [];

        foreach ($indicateurs as $indicateur) {
            $mesure = $mesures->get($indicateur->id_indicateur);
            $estAutomatique = $indicateur->dimension->code_dimension === CalculEvaluationService::DIMENSION_PLAN_ACTION;

            $besoin = match (true) {
                ! $estAutomatique && ! $this->estSaisie($indicateur, $mesure) => ['saisie', 'indicateur non saisi (valeur, note ou N/A)'],
                $mesure?->statut === Statut::NonConforme && ! in_array($indicateur->id_indicateur, $avecAction, true) => ['action', 'non conforme : créer une action corrective'],
                $mesure?->statut === Statut::ASurveiller && ! in_array($indicateur->id_indicateur, [...$avecAction, ...$avecRecommandation], true) => ['recommandation', 'à surveiller : rédiger une recommandation'],
                default => null,
            };

            if ($besoin !== null) {
                $controles[] = [
                    'id_indicateur' => $indicateur->id_indicateur,
                    'code' => $indicateur->code,
                    'besoin' => $besoin[0],
                    'message' => "{$indicateur->code} · {$besoin[1]}",
                ];
            }
        }

        return $controles;
    }

    private function estSaisie(Indicateur $indicateur, ?Mesure $mesure): bool
    {
        if ($mesure === null) {
            return false;
        }

        if ($mesure->non_applicable) {
            return true;
        }

        return $indicateur->type === TypeIndicateur::Note0A4 ? $mesure->note !== null : $mesure->valeur !== null;
    }

    private function exigerControlesSatisfaits(Evaluation $evaluation, string $message): void
    {
        $controles = $this->controles($evaluation);

        if ($controles !== []) {
            throw new RegleMetierException(
                sprintf('%s : %d point(s) à traiter.', $message, count($controles)),
                array_column($controles, 'message'),
            );
        }
    }

    private function exigerStatut(Evaluation $evaluation, StatutEvaluation $attendu, string $operation): void
    {
        if ($evaluation->statut !== $attendu) {
            throw new RegleMetierException(sprintf(
                'Une évaluation « %s » ne peut pas %s (statut requis : « %s »).',
                $evaluation->statut->libelle(),
                $operation,
                $attendu->libelle(),
            ));
        }
    }
}
