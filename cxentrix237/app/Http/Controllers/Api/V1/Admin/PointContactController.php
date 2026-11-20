<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\EnregistrerPointContactRequest;
use App\Http\Resources\PointContactResource;
use App\Models\PointContact;
use App\Models\Site;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Points de collecte QR d'un site (super administrateur).
 */
class PointContactController extends Controller
{
    public function store(EnregistrerPointContactRequest $request, Site $site): JsonResponse
    {
        $point = $site->pointsContact()->create([
            ...$request->validated(),
            'code_qr' => $this->nouveauCodeQr(),
        ]);

        return (new PointContactResource($point->refresh()))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(EnregistrerPointContactRequest $request, PointContact $pointContact): PointContactResource
    {
        $pointContact->update($request->validated());

        return new PointContactResource($pointContact);
    }

    /**
     * Un point qui a déjà reçu des réponses doit être désactivé, pas supprimé.
     */
    public function destroy(PointContact $pointContact): JsonResponse|Response
    {
        if ($pointContact->reponses()->exists()) {
            return response()->json([
                'message' => 'Ce point de contact a déjà reçu des réponses : désactivez-le plutôt que de le supprimer.',
            ], Response::HTTP_CONFLICT);
        }

        $pointContact->delete();

        return response()->noContent();
    }

    /**
     * Code court, unique et difficile à deviner, utilisé dans l'adresse du questionnaire QR.
     */
    private function nouveauCodeQr(): string
    {
        do {
            $code = Str::lower(Str::random(10));
        } while (PointContact::where('code_qr', $code)->exists());

        return $code;
    }
}
