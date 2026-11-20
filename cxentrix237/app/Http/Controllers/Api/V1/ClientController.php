<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ClientResource;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ClientController extends Controller
{
    /**
     * Clients visibles par l'utilisateur : tous pour RTA, uniquement le sien pour un utilisateur client.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $clients = Client::visiblesPar($request->user())
            ->with(['sites' => fn ($requete) => $requete->orderBy('nom_site'), 'sites.pointsContact', 'modules'])
            ->withCount('utilisateurs')
            ->orderBy('raison_sociale')
            ->get();

        return ClientResource::collection($clients);
    }

    public function show(Client $client): ClientResource
    {
        Gate::authorize('view', $client);

        return new ClientResource($client->load([
            'sites' => fn ($requete) => $requete->orderBy('nom_site')->withCount('evaluations'),
            'sites.pointsContact' => fn ($requete) => $requete->withCount('reponses'),
            'modules',
        ])->loadCount('utilisateurs'));
    }
}
