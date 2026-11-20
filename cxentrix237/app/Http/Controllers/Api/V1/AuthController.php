<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ConnexionRequest;
use App\Http\Resources\UtilisateurResource;
use App\Services\AuthentificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    /**
     * Ouvre une session (UC01) et renvoie le jeton d'API à envoyer en en-tête « Authorization: Bearer ».
     */
    public function connexion(ConnexionRequest $request, AuthentificationService $authentification): JsonResponse
    {
        ['utilisateur' => $utilisateur, 'jeton' => $jeton] = $authentification->connecter(
            $request->string('email')->lower()->toString(),
            $request->string('mot_de_passe')->toString(),
            $request->boolean('se_souvenir'),
        );

        return response()->json([
            'jeton' => $jeton,
            'utilisateur' => new UtilisateurResource($utilisateur),
        ]);
    }

    /**
     * Profil, rôle et droits de l'utilisateur connecté.
     */
    public function moi(Request $request): UtilisateurResource
    {
        return new UtilisateurResource($request->user()->loadMissing('client'));
    }

    /**
     * Révoque le jeton utilisé pour la requête.
     */
    public function deconnexion(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
