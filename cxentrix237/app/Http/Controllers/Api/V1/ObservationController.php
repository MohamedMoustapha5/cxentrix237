<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StatutEvaluation;
use App\Exceptions\RegleMetierException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\EnregistrerObservationRequest;
use App\Http\Resources\ObservationResource;
use App\Models\Evaluation;
use App\Models\Observation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Constats, points forts et recommandations d'une évaluation (F08).
 */
class ObservationController extends Controller
{
    public function store(EnregistrerObservationRequest $request, Evaluation $evaluation): JsonResponse
    {
        $observation = $evaluation->observations()->create([...$request->validated(), 'date_creation' => now()]);

        return (new ObservationResource($observation->load('indicateur')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(EnregistrerObservationRequest $request, Observation $observation): ObservationResource
    {
        $observation->update([...$request->validated(), 'id_indicateur' => $request->validated('id_indicateur')]);

        return new ObservationResource($observation->load('indicateur'));
    }

    public function destroy(Observation $observation): Response
    {
        Gate::authorize('view', $observation->evaluation->site->client);

        if ($observation->evaluation->statut !== StatutEvaluation::Ouverte) {
            throw new RegleMetierException("L'évaluation est « {$observation->evaluation->statut->libelle()} » : ses observations ne peuvent plus être supprimées.");
        }

        $observation->delete();

        return response()->noContent();
    }
}
