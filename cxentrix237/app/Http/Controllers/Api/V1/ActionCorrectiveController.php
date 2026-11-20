<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StatutAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreerActionCorrectiveRequest;
use App\Http\Resources\ActionCorrectiveResource;
use App\Models\ActionCorrective;
use App\Models\Evaluation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Création d'une action corrective depuis l'évaluation (non-conformité ou recommandation).
 * Le suivi des statuts et l'écran « Plan d'action » arrivent à l'étape 8.
 */
class ActionCorrectiveController extends Controller
{
    public function store(CreerActionCorrectiveRequest $request, Evaluation $evaluation): JsonResponse
    {
        $action = DB::transaction(function () use ($request, $evaluation): ActionCorrective {
            $action = $evaluation->actionsCorrectives()->create([
                ...$request->validated(),
                'statut' => StatutAction::AFaire,
                'id_createur' => $request->user()->id_utilisateur,
            ]);

            $action->historique()->create([
                'ancien_statut' => null,
                'nouveau_statut' => StatutAction::AFaire->value,
                'commentaire' => "Créée lors de l'évaluation {$evaluation->periode->libelle()}.",
                'date_modif' => now(),
                'id_utilisateur' => $request->user()->id_utilisateur,
            ]);

            return $action;
        });

        return (new ActionCorrectiveResource($action->load(['indicateur', 'responsable'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
