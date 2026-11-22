<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreerActionCorrectiveRequest;
use App\Http\Resources\ActionCorrectiveResource;
use App\Models\Evaluation;
use App\Services\PlanActionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Action corrective créée depuis la fiche d'une évaluation ouverte (non-conformité ou recommandation).
 * Le suivi se fait ensuite dans le plan d'action (PlanActionController).
 */
class ActionCorrectiveController extends Controller
{
    public function store(CreerActionCorrectiveRequest $request, Evaluation $evaluation, PlanActionService $planAction): JsonResponse
    {
        $action = $planAction->creer($evaluation, $request->validated(), $request->user());

        return (new ActionCorrectiveResource($action->load(['indicateur', 'responsable'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
