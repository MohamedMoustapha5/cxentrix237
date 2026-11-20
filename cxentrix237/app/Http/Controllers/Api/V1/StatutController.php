<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Dimension;
use App\Models\Indicateur;
use App\Models\Module;
use Illuminate\Http\JsonResponse;

class StatutController extends Controller
{
    /**
     * État de l'API, utilisé par le frontend React pour vérifier la connexion au backend.
     */
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'application' => config('app.name'),
            'version_api' => 'v1',
            'referentiel' => [
                'dimensions' => Dimension::count(),
                'modules' => Module::count(),
                'indicateurs' => Indicateur::actifs()->count(),
            ],
        ]);
    }
}
