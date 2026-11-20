<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\EcarterReponseRequest;
use App\Http\Resources\ReponseClientResource;
use App\Models\Client;
use App\Models\Periode;
use App\Models\ReponseClient;
use App\Services\CollecteQrService;
use App\Services\SatisfactionService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Réponses QR d'un client (CDC §7.6) : consultation filtrée, réponses à vérifier,
 * écart des réponses abusives avec motif et auteur, réintégration.
 */
class ReponseClientController extends Controller
{
    public const STATUTS = ['toutes', 'retenues', 'ecartees', 'a_verifier'];

    public function __construct(private CollecteQrService $collecte) {}

    public function index(Request $request, Client $client, SatisfactionService $satisfaction): AnonymousResourceCollection
    {
        Gate::authorize('view', $client);

        $filtres = $request->validate([
            'site' => ['nullable', 'integer', Rule::exists('site', 'id_site')->where('id_client', $client->id_client)],
            'periode' => ['nullable', 'integer', 'exists:periode,id_periode'],
            'statut' => ['nullable', Rule::in(self::STATUTS)],
        ]);

        $site = isset($filtres['site']) ? $client->sites()->findOrFail($filtres['site']) : null;
        $periode = isset($filtres['periode']) ? Periode::findOrFail($filtres['periode']) : null;

        $reponses = ReponseClient::query()
            ->whereHas('pointContact.site', fn ($requete) => $requete->whereBelongsTo($client))
            ->when($site, fn ($requete) => $requete->whereHas('pointContact', fn ($points) => $points->whereBelongsTo($site)))
            ->when($periode, fn ($requete) => $requete->whereBetween('date_reponse', [$periode->debut(), $periode->fin()]))
            ->when(($filtres['statut'] ?? 'toutes') === 'retenues', fn ($requete) => $requete->retenues())
            ->when(($filtres['statut'] ?? 'toutes') === 'ecartees', fn ($requete) => $requete->where('ecartee', true))
            ->when(($filtres['statut'] ?? 'toutes') === 'a_verifier', fn ($requete) => $requete->retenues()->aVerifier())
            ->with(['pointContact.site', 'ecarteePar'])
            ->orderByDesc('date_reponse')
            ->orderByDesc('id_reponse')
            ->paginate(25)
            ->withQueryString();

        return ReponseClientResource::collection($reponses)->additional([
            'resume' => $site && $periode ? $satisfaction->resume($site, $periode) : null,
        ]);
    }

    public function ecarter(EcarterReponseRequest $request, ReponseClient $reponse): ReponseClientResource
    {
        $this->collecte->ecarter($reponse, $request->validated('motif'), $request->user());

        return new ReponseClientResource($reponse->load(['pointContact.site', 'ecarteePar']));
    }

    public function reintegrer(ReponseClient $reponse): ReponseClientResource
    {
        Gate::authorize('view', $reponse->pointContact->site->client);

        $this->collecte->reintegrer($reponse);

        return new ReponseClientResource($reponse->load(['pointContact.site', 'ecarteePar']));
    }
}
