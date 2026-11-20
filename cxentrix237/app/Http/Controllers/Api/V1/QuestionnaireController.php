<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RepondreQuestionnaireRequest;
use App\Models\PointContact;
use App\Services\CollecteQrService;
use App\Services\QrCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Questionnaire public ouvert par le QR Code (UC04), sans compte, et image du QR Code.
 */
class QuestionnaireController extends Controller
{
    private const MESSAGE_INDISPONIBLE = 'Ce questionnaire n’est pas disponible pour le moment. Merci de votre intérêt.';

    public function show(string $code): JsonResponse
    {
        $point = $this->pointDisponible($code);

        if ($point === null) {
            return $this->indisponible();
        }

        $client = $point->site->client;

        return response()->json(['data' => [
            'code' => $point->code_qr,
            'url' => $point->urlQuestionnaire(),
            'point' => $point->libelle,
            'site' => ['nom_site' => $point->site->nom_site, 'ville' => $point->site->ville],
            'client' => [
                'raison_sociale' => $client->raison_sociale,
                'logo_url' => $client->urlLogo(),
            ],
        ]]);
    }

    public function repondre(RepondreQuestionnaireRequest $request, string $code, CollecteQrService $collecte): JsonResponse
    {
        $point = $this->pointDisponible($code);

        if ($point === null) {
            return $this->indisponible();
        }

        $reponse = $collecte->enregistrer(
            $point,
            $request->validated(),
            $collecte->empreinte($request->validated('appareil'), $request->ip(), $request->userAgent()),
        );

        if ($reponse === null) {
            return response()->json([
                'enregistree' => false,
                'message' => 'Vous avez déjà répondu il y a quelques minutes : votre premier avis est conservé. Merci !',
            ]);
        }

        return response()->json([
            'enregistree' => true,
            'message' => 'Merci pour votre avis !',
        ], Response::HTTP_CREATED);
    }

    /**
     * Image du QR Code (SVG par défaut, PNG avec ?format=png), téléchargeable avec ?telechargement=1.
     * Publique : elle ne contient que l'adresse du questionnaire, déjà imprimée sur les supports.
     */
    public function qr(Request $request, string $code, QrCodeService $qrCodes): Response|JsonResponse
    {
        $point = PointContact::with('site')->where('code_qr', $code)->first();

        if ($point === null) {
            return $this->indisponible();
        }

        $format = in_array($request->query('format'), QrCodeService::FORMATS, true) ? $request->query('format') : 'svg';
        $image = $qrCodes->generer($point, $format);

        $entetes = ['Content-Type' => $image->getMimeType(), 'Cache-Control' => 'public, max-age=3600'];

        if ($request->boolean('telechargement')) {
            $nom = Str::slug("qr {$point->site->nom_site} {$point->libelle}").'.'.$format;
            $entetes['Content-Disposition'] = "attachment; filename=\"{$nom}\"";
        }

        return response($image->getString(), Response::HTTP_OK, $entetes);
    }

    /**
     * Point actif d'un site dont le client est actif (UC04, scénario 1a).
     */
    private function pointDisponible(string $code): ?PointContact
    {
        $point = PointContact::with('site.client')->where('code_qr', $code)->first();

        return $point !== null && $point->actif && $point->site->client->actif ? $point : null;
    }

    private function indisponible(): JsonResponse
    {
        return response()->json(['message' => self::MESSAGE_INDISPONIBLE], Response::HTTP_NOT_FOUND);
    }
}
