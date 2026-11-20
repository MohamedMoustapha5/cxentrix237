<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SaisirMesuresRequest;
use App\Models\Evaluation;
use App\Models\Mesure;
use App\Services\CalculEvaluationService;
use App\Services\FicheEvaluationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Saisie de la grille (UC06, étapes 3 et 4) : chaque enregistrement relance le calcul des
 * scores, renvoyés aussitôt (« calcul en direct »). Date et auteur de chaque saisie sont tracés.
 */
class MesureController extends Controller
{
    public function saisir(SaisirMesuresRequest $request, Evaluation $evaluation, CalculEvaluationService $calcul, FicheEvaluationService $fiches): JsonResponse
    {
        DB::transaction(function () use ($request, $evaluation, $calcul): void {
            foreach ($request->validated('mesures') as $mesure) {
                $nonApplicable = (bool) ($mesure['non_applicable'] ?? false);
                $valeur = $nonApplicable ? null : ($mesure['valeur'] ?? null);
                $note = $nonApplicable ? null : ($mesure['note'] ?? null);
                $cle = ['id_evaluation' => $evaluation->id_evaluation, 'id_indicateur' => $mesure['id_indicateur']];

                if (! $nonApplicable && $valeur === null && $note === null) {
                    Mesure::where($cle)->delete();

                    continue;
                }

                Mesure::upsert([[
                    ...$cle,
                    'valeur' => $valeur,
                    'note' => $note,
                    'non_applicable' => $nonApplicable,
                    'score' => null,
                    'statut' => null,
                    'date_saisie' => now(),
                    'id_saisi_par' => $request->user()->id_utilisateur,
                ]], ['id_evaluation', 'id_indicateur'], ['valeur', 'note', 'non_applicable', 'score', 'statut', 'date_saisie', 'id_saisi_par']);
            }

            $calcul->calculer($evaluation);
        });

        return response()->json(['data' => $fiches->fiche($evaluation)]);
    }
}
