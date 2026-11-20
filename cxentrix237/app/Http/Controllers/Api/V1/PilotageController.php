<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Services\TableauDeBordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Tableaux de bord d'un site (F05, F06) : accueil, dimension, satisfaction, comparaisons.
 * « ?periode= » choisit le mois ; par défaut, la dernière évaluation publiée.
 * Un utilisateur client ne voit que les sites de son entreprise (ClientPolicy).
 */
class PilotageController extends Controller
{
    public function __construct(private TableauDeBordService $tableaux) {}

    public function accueil(Request $request, Site $site): JsonResponse
    {
        return $this->reponse($this->tableaux->accueil($site, $this->periode($request, $site)));
    }

    public function dimension(Request $request, Site $site, string $code): JsonResponse
    {
        return $this->reponse($this->tableaux->dimension($site, $code, $this->periode($request, $site)));
    }

    public function satisfaction(Request $request, Site $site): JsonResponse
    {
        return $this->reponse($this->tableaux->satisfaction($site, $this->periode($request, $site)));
    }

    public function comparaisons(Request $request, Site $site): JsonResponse
    {
        return $this->reponse($this->tableaux->comparaisons($site, $this->periode($request, $site)));
    }

    private function periode(Request $request, Site $site): ?int
    {
        Gate::authorize('view', $site->client);

        return $request->validate(['periode' => ['nullable', 'integer', 'exists:periode,id_periode']])['periode'] ?? null;
    }

    /**
     * @param  array<string, mixed>  $donnees
     */
    private function reponse(array $donnees): JsonResponse
    {
        return response()->json(['data' => $donnees]);
    }
}
