<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\EnregistrerUtilisateurRequest;
use App\Http\Resources\UtilisateurResource;
use App\Models\Utilisateur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Comptes utilisateurs (super administrateur, F14).
 */
class UtilisateurController extends Controller
{
    /**
     * Filtres : ?client={id_client} pour les comptes d'un client, ?equipe=rta pour le personnel RTA.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $utilisateurs = Utilisateur::with('client')
            ->when($request->filled('client'), fn ($requete) => $requete->where('id_client', $request->integer('client')))
            ->when($request->query('equipe') === 'rta', fn ($requete) => $requete->whereIn('role', [Role::SuperAdmin, Role::Consultant]))
            ->orderBy('nom')
            ->orderBy('prenom')
            ->get();

        return UtilisateurResource::collection($utilisateurs);
    }

    public function store(EnregistrerUtilisateurRequest $request): JsonResponse
    {
        $utilisateur = Utilisateur::create($request->validated());

        return (new UtilisateurResource($utilisateur->load('client')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Un changement de mot de passe ou une désactivation ferme toutes les sessions du compte.
     */
    public function update(EnregistrerUtilisateurRequest $request, Utilisateur $utilisateur): UtilisateurResource
    {
        $donnees = collect($request->validated())
            ->when(! $request->filled('mot_de_passe'), fn ($collection) => $collection->except('mot_de_passe'))
            ->all();

        if (($donnees['role'] ?? null) !== null && Role::from($donnees['role'])->estInterneRta()) {
            $donnees['id_client'] = null;
        }

        $utilisateur->update($donnees);

        if ($request->filled('mot_de_passe') || ! $utilisateur->actif) {
            $utilisateur->tokens()->delete();
        }

        return new UtilisateurResource($utilisateur->load('client'));
    }

    /**
     * Lève le blocage de 15 minutes après 5 échecs de connexion.
     */
    public function debloquer(Utilisateur $utilisateur): UtilisateurResource
    {
        $utilisateur->forceFill(['tentatives_echouees' => 0, 'bloque_jusqua' => null])->save();

        return new UtilisateurResource($utilisateur->load('client'));
    }
}
