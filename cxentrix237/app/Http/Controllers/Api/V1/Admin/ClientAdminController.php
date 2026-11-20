<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\EnregistrerClientRequest;
use App\Http\Requests\Api\V1\Admin\LogoClientRequest;
use App\Http\Requests\Api\V1\Admin\SouscriptionsRequest;
use App\Http\Resources\ClientResource;
use App\Models\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Administration des clients (super administrateur) : fiche, logo et modules souscrits.
 */
class ClientAdminController extends Controller
{
    private const DOSSIER_LOGOS = 'logos';

    public function store(EnregistrerClientRequest $request): JsonResponse
    {
        $client = Client::create($request->validated());

        return (new ClientResource($client->load(['sites', 'modules'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(EnregistrerClientRequest $request, Client $client): ClientResource
    {
        $client->update($request->validated());

        return new ClientResource($client->load(['sites', 'modules']));
    }

    /**
     * Remplace le logo du client. Le fichier est stocké hors du dossier public et servi par
     * la route publique « clients.logo » (aussi utilisée par le formulaire QR).
     */
    public function logo(LogoClientRequest $request, Client $client): ClientResource
    {
        $ancienLogo = $client->logo;
        $chemin = $request->file('logo')->store(self::DOSSIER_LOGOS, 'local');

        $client->update(['logo' => $chemin]);

        if ($ancienLogo !== null) {
            Storage::disk('local')->delete($ancienLogo);
        }

        return new ClientResource($client->load(['sites', 'modules']));
    }

    public function afficherLogo(Client $client): Response
    {
        abort_if($client->logo === null || ! Storage::disk('local')->exists($client->logo), Response::HTTP_NOT_FOUND);

        return Storage::disk('local')->response($client->logo, headers: ['Cache-Control' => 'public, max-age=86400']);
    }

    /**
     * Active les modules cochés et désactive les autres, sans effacer l'historique des souscriptions.
     */
    public function modules(SouscriptionsRequest $request, Client $client): ClientResource
    {
        $selection = collect($request->validated('modules'))->map(fn ($id): int => (int) $id);

        DB::transaction(function () use ($client, $selection): void {
            $existantes = $client->modules()->pluck('module.id_module');

            foreach ($selection->diff($existantes) as $idModule) {
                $client->modules()->attach($idModule, ['date_activation' => now()->toDateString(), 'actif' => true]);
            }

            foreach ($existantes as $idModule) {
                $client->modules()->updateExistingPivot($idModule, ['actif' => $selection->contains($idModule)]);
            }
        });

        return new ClientResource($client->load(['sites', 'modules']));
    }
}
