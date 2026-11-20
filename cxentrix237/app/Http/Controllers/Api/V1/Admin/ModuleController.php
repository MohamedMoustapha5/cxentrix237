<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\PonderationsRequest;
use App\Http\Resources\ModuleResource;
use App\Models\Dimension;
use App\Models\Module;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

/**
 * Modules sectoriels et pondération des dimensions (super administrateur, F15).
 */
class ModuleController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $modules = Module::with('ponderations.dimension')
            ->withCount(['indicateurs', 'clients'])
            ->orderBy('id_module')
            ->get();

        return ModuleResource::collection($modules)->additional([
            'dimensions' => Dimension::orderBy('code_dimension')->get()->map(fn (Dimension $dimension): array => [
                'id' => $dimension->id_dimension,
                'code' => $dimension->code_dimension,
                'libelle' => $dimension->libelle,
                'poids_defaut' => (float) $dimension->poids_defaut,
            ]),
            'seuils' => config('cxentrix.calcul'),
        ]);
    }

    /**
     * Les évaluations clôturées gardent leurs scores : la nouvelle pondération ne s'applique qu'aux suivantes.
     */
    public function ponderations(PonderationsRequest $request, Module $module): ModuleResource
    {
        $dimensions = Dimension::pluck('id_dimension', 'code_dimension');

        DB::transaction(function () use ($request, $module, $dimensions): void {
            foreach ($request->validated('ponderations') as $code => $poids) {
                $module->dimensions()->syncWithoutDetaching([$dimensions[$code] => ['poids' => $poids]]);
            }
        });

        return new ModuleResource($module->load('ponderations.dimension')->loadCount(['indicateurs', 'clients']));
    }
}
