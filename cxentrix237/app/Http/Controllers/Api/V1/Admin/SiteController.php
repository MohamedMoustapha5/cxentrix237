<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\EnregistrerSiteRequest;
use App\Http\Resources\SiteResource;
use App\Models\Client;
use App\Models\ReponseClient;
use App\Models\Site;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Sites évalués d'un client (super administrateur).
 */
class SiteController extends Controller
{
    public function store(EnregistrerSiteRequest $request, Client $client): JsonResponse
    {
        $site = $client->sites()->create($request->validated());

        return (new SiteResource($site->load('pointsContact')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(EnregistrerSiteRequest $request, Site $site): SiteResource
    {
        $site->update($request->validated());

        return new SiteResource($site->load('pointsContact'));
    }

    /**
     * Un site déjà évalué ou ayant reçu des réponses QR est conservé pour l'historique.
     */
    public function destroy(Site $site): JsonResponse|Response
    {
        $aDesReponses = ReponseClient::whereIn('id_point', $site->pointsContact()->select('id_point'))->exists();

        if ($site->evaluations()->exists() || $aDesReponses) {
            return response()->json([
                'message' => 'Ce site a déjà des évaluations ou des réponses QR : il ne peut pas être supprimé.',
            ], Response::HTTP_CONFLICT);
        }

        DB::transaction(function () use ($site): void {
            $site->pointsContact()->delete();
            $site->delete();
        });

        return response()->noContent();
    }
}
