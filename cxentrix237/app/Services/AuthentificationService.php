<?php

namespace App\Services;

use App\Models\Utilisateur;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Connexion d'un utilisateur (UC01) : vérification du mot de passe, verrouillage après
 * échecs consécutifs, refus des comptes désactivés et émission du jeton d'API.
 */
class AuthentificationService
{
    public const MESSAGE_IDENTIFIANTS_INCORRECTS = 'Adresse e-mail ou mot de passe incorrect.';

    public const MESSAGE_COMPTE_DESACTIVE = 'Ce compte est désactivé. Contactez votre administrateur.';

    public const MESSAGE_CLIENT_DESACTIVE = 'L\'accès de votre entreprise est suspendu. Contactez RED TRAVEL ACADEMY.';

    /**
     * @return array{utilisateur: Utilisateur, jeton: string}
     *
     * @throws ValidationException
     */
    public function connecter(string $email, string $motDePasse, bool $seSouvenir = false): array
    {
        $utilisateur = Utilisateur::with('client')->where('email', $email)->first();

        if ($utilisateur === null) {
            throw $this->refus(self::MESSAGE_IDENTIFIANTS_INCORRECTS);
        }

        if ($utilisateur->estBloque()) {
            throw $this->refus($this->messageCompteBloque($utilisateur));
        }

        if (! Hash::check($motDePasse, $utilisateur->mot_de_passe)) {
            $this->enregistrerEchec($utilisateur);
        }

        if (! $utilisateur->actif) {
            throw $this->refus(self::MESSAGE_COMPTE_DESACTIVE);
        }

        if ($utilisateur->client !== null && ! $utilisateur->client->actif) {
            throw $this->refus(self::MESSAGE_CLIENT_DESACTIVE);
        }

        $utilisateur->forceFill([
            'tentatives_echouees' => 0,
            'bloque_jusqua' => null,
            'derniere_connexion' => now(),
        ])->save();

        $expiration = $seSouvenir
            ? now()->addDays(config('cxentrix.authentification.duree_jeton_se_souvenir_jours'))
            : now()->addHours(config('cxentrix.authentification.duree_jeton_heures'));

        return [
            'utilisateur' => $utilisateur,
            'jeton' => $utilisateur->createToken('cxentrix237-front', ['*'], $expiration)->plainTextToken,
        ];
    }

    /**
     * Incrémente le compteur d'échecs et bloque le compte quand le maximum est atteint.
     *
     * @throws ValidationException
     */
    private function enregistrerEchec(Utilisateur $utilisateur): never
    {
        $tentativesMax = config('cxentrix.authentification.tentatives_max');
        $tentatives = $utilisateur->tentatives_echouees + 1;

        if ($tentatives >= $tentativesMax) {
            $utilisateur->forceFill([
                'tentatives_echouees' => 0,
                'bloque_jusqua' => now()->addMinutes(config('cxentrix.authentification.duree_blocage_minutes')),
            ])->save();

            throw $this->refus($this->messageCompteBloque($utilisateur));
        }

        $utilisateur->forceFill(['tentatives_echouees' => $tentatives])->save();

        $restantes = $tentativesMax - $tentatives;

        throw $this->refus(self::MESSAGE_IDENTIFIANTS_INCORRECTS.' '.trans_choice(
            '{1} Il vous reste :count tentative avant le blocage du compte.|[2,*] Il vous reste :count tentatives avant le blocage du compte.',
            $restantes,
        ));
    }

    private function messageCompteBloque(Utilisateur $utilisateur): string
    {
        $tentativesMax = config('cxentrix.authentification.tentatives_max');

        return "Compte bloqué après {$tentativesMax} tentatives échouées. Réessayez à {$utilisateur->bloque_jusqua->format('H:i')}.";
    }

    private function refus(string $message): ValidationException
    {
        return ValidationException::withMessages(['email' => $message]);
    }
}
