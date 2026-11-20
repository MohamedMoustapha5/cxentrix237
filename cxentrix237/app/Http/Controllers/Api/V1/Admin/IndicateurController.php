<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\EnregistrerIndicateurRequest;
use App\Http\Resources\IndicateurResource;
use App\Models\Indicateur;
use App\Models\Module;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Référentiel d'indicateurs d'un module (super administrateur, F03).
 * Un indicateur n'est jamais supprimé : il est désactivé pour préserver l'historique.
 */
class IndicateurController extends Controller
{
    public function index(Module $module): AnonymousResourceCollection
    {
        return IndicateurResource::collection(
            $module->indicateurs()->with('dimension')->orderBy('ordre')->orderBy('code')->get()
        );
    }

    public function store(EnregistrerIndicateurRequest $request, Module $module): JsonResponse
    {
        $indicateur = $module->indicateurs()->create([
            'ordre' => (int) $module->indicateurs()->max('ordre') + 1,
            ...$request->validated(),
        ]);

        return (new IndicateurResource($indicateur->refresh()->load('dimension')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(EnregistrerIndicateurRequest $request, Indicateur $indicateur): IndicateurResource
    {
        $indicateur->update($request->validated());

        return new IndicateurResource($indicateur->load('dimension'));
    }
}
