<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreerEvaluationRequest;
use App\Http\Resources\EvaluationResource;
use App\Models\Client;
use App\Models\Evaluation;
use App\Models\Periode;
use App\Models\Site;
use App\Services\CycleEvaluationService;
use App\Services\FicheEvaluationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Évaluations terrain (UC06, F05 à F08) : liste par client, fiche, création et cycle de vie
 * Brouillon → Ouverte ⇄ En revue → Clôturée. Chaque transition renvoie la fiche à jour.
 */
class EvaluationController extends Controller
{
    public function __construct(
        private CycleEvaluationService $cycle,
        private FicheEvaluationService $fiches,
    ) {}

    public function index(Client $client): AnonymousResourceCollection
    {
        Gate::authorize('view', $client);

        $evaluations = Evaluation::query()
            ->whereHas('site', fn ($requete) => $requete->whereBelongsTo($client))
            ->with(['site', 'periode', 'auteur'])
            ->orderByDesc(Periode::select('annee')->whereColumn('periode.id_periode', 'evaluation.id_periode'))
            ->orderByDesc(Periode::select('mois')->whereColumn('periode.id_periode', 'evaluation.id_periode'))
            ->get();

        return EvaluationResource::collection($evaluations);
    }

    public function store(CreerEvaluationRequest $request, Site $site): JsonResponse
    {
        $evaluation = $this->cycle->creer($site, Periode::findOrFail($request->integer('id_periode')), $request->user());

        return $this->fiche($evaluation)->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Evaluation $evaluation): JsonResponse
    {
        $this->autoriser($evaluation);

        return $this->fiche($evaluation);
    }

    public function destroy(Evaluation $evaluation): Response
    {
        $this->autoriser($evaluation);
        $this->cycle->supprimer($evaluation);

        return response()->noContent();
    }

    public function ouvrir(Evaluation $evaluation): JsonResponse
    {
        $this->autoriser($evaluation);
        $this->cycle->ouvrir($evaluation);

        return $this->fiche($evaluation);
    }

    public function recalculer(Evaluation $evaluation): JsonResponse
    {
        $this->autoriser($evaluation);
        $this->cycle->recalculer($evaluation);

        return $this->fiche($evaluation);
    }

    public function passerEnRevue(Evaluation $evaluation): JsonResponse
    {
        $this->autoriser($evaluation);
        $this->cycle->passerEnRevue($evaluation);

        return $this->fiche($evaluation);
    }

    public function demanderCorrections(Evaluation $evaluation): JsonResponse
    {
        $this->autoriser($evaluation);
        $this->cycle->demanderCorrections($evaluation);

        return $this->fiche($evaluation);
    }

    public function cloturer(Evaluation $evaluation): JsonResponse
    {
        $this->autoriser($evaluation);
        $this->cycle->cloturer($evaluation);

        return $this->fiche($evaluation);
    }

    private function autoriser(Evaluation $evaluation): void
    {
        Gate::authorize('view', $evaluation->site->client);
    }

    private function fiche(Evaluation $evaluation): JsonResponse
    {
        return response()->json(['data' => $this->fiches->fiche($evaluation)]);
    }
}
