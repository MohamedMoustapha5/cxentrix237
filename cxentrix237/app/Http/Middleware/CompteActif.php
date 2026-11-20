<?php

namespace App\Http\Middleware;

use App\Services\AuthentificationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Coupe l'accès d'un utilisateur déjà connecté dont le compte ou l'entreprise a été désactivé.
 */
class CompteActif
{
    /**
     * Permet au frontend de distinguer un compte coupé (déconnexion) d'un simple accès refusé.
     */
    public const CODE_COMPTE_INACTIF = 'COMPTE_INACTIF';

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $utilisateur = $request->user()?->loadMissing('client');

        if ($utilisateur === null) {
            return $next($request);
        }

        $message = match (true) {
            ! $utilisateur->actif => AuthentificationService::MESSAGE_COMPTE_DESACTIVE,
            $utilisateur->client !== null && ! $utilisateur->client->actif => AuthentificationService::MESSAGE_CLIENT_DESACTIVE,
            default => null,
        };

        if ($message !== null) {
            $utilisateur->currentAccessToken()?->delete();

            return response()->json(['message' => $message, 'code' => self::CODE_COMPTE_INACTIF], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
