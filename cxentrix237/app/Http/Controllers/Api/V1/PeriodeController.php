<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PeriodeResource;
use App\Models\Periode;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Mois de référence disponibles pour les évaluations et les tableaux de bord.
 */
class PeriodeController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return PeriodeResource::collection(Periode::orderBy('annee')->orderBy('mois')->get());
    }
}
