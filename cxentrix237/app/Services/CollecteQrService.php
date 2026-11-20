<?php

namespace App\Services;

use App\Enums\StatutEvaluation;
use App\Exceptions\RegleMetierException;
use App\Models\Evaluation;
use App\Models\PointContact;
use App\Models\ReponseClient;
use App\Models\Site;
use App\Models\Utilisateur;
use Carbon\CarbonInterface;

/**
 * Collecte des avis par QR Code (UC04, CDC §7.6) : enregistrement horodaté, anti-doublon,
 * écart des réponses abusives avec traçabilité, et recalcul de l'évaluation ouverte du mois (F11).
 */
class CollecteQrService
{
    public function __construct(private CalculEvaluationService $calcul) {}

    /**
     * Empreinte non réversible de l'appareil : identifiant tiré au hasard par le navigateur,
     * à défaut adresse IP et navigateur. Aucune donnée d'identification n'est conservée en clair.
     */
    public function empreinte(?string $identifiantAppareil, ?string $ip, ?string $navigateur): string
    {
        $source = filled($identifiantAppareil) ? 'appareil:'.$identifiantAppareil : 'reseau:'.$ip.'|'.$navigateur;

        return hash_hmac('sha256', $source, (string) config('app.key'));
    }

    /**
     * Enregistre la réponse, ou renvoie null si le même appareil a déjà répondu sur ce site
     * dans le délai anti-doublon (UC04, scénario 4a : réponse ignorée).
     *
     * @param  array{csat: int, nps: int, ces: int, commentaire?: ?string, consentement?: bool, contact?: ?string}  $donnees
     */
    public function enregistrer(PointContact $point, array $donnees, string $empreinte): ?ReponseClient
    {
        $doublon = ReponseClient::query()
            ->where('empreinte_appareil', $empreinte)
            ->whereIn('id_point', PointContact::where('id_site', $point->id_site)->select('id_point'))
            ->where('date_reponse', '>=', now()->subMinutes((int) config('cxentrix.questionnaire.delai_doublon_minutes')))
            ->exists();

        if ($doublon) {
            return null;
        }

        $consentement = (bool) ($donnees['consentement'] ?? false);

        $reponse = $point->reponses()->create([
            'csat' => $donnees['csat'],
            'nps' => $donnees['nps'],
            'ces' => $donnees['ces'],
            'commentaire' => filled($donnees['commentaire'] ?? null) ? trim($donnees['commentaire']) : null,
            'consentement' => $consentement,
            'contact' => $consentement ? trim((string) ($donnees['contact'] ?? '')) : null,
            'date_reponse' => now(),
            'empreinte_appareil' => $empreinte,
        ]);

        $this->recalculerEvaluationOuverte($point->site, $reponse->date_reponse);

        return $reponse;
    }

    public function ecarter(ReponseClient $reponse, string $motif, Utilisateur $administrateur): void
    {
        $this->exigerMoisNonFige($reponse);

        $reponse->forceFill([
            'ecartee' => true,
            'motif_ecart' => $motif,
            'date_ecart' => now(),
            'id_ecartee_par' => $administrateur->id_utilisateur,
        ])->save();

        $this->recalculerEvaluationOuverte($reponse->pointContact->site, $reponse->date_reponse);
    }

    public function reintegrer(ReponseClient $reponse): void
    {
        $this->exigerMoisNonFige($reponse);

        $reponse->forceFill(['ecartee' => false, 'motif_ecart' => null, 'date_ecart' => null, 'id_ecartee_par' => null])->save();

        $this->recalculerEvaluationOuverte($reponse->pointContact->site, $reponse->date_reponse);
    }

    /**
     * CSAT, NPS et CES de l'évaluation ouverte du site pour ce mois suivent les réponses (F11).
     * Une évaluation en revue sera recalculée à sa clôture ; une évaluation clôturée reste figée.
     */
    private function recalculerEvaluationOuverte(Site $site, CarbonInterface $date): void
    {
        $evaluation = $this->evaluationDuMois($site, $date);

        if ($evaluation?->statut !== StatutEvaluation::Ouverte) {
            return;
        }

        try {
            $this->calcul->calculer($evaluation);
        } catch (RegleMetierException) {
            // Client sans module unique : l'évaluation affichera l'erreur, la réponse reste enregistrée.
        }
    }

    /**
     * Les résultats d'un mois clôturé sont figés : ses réponses ne peuvent plus être écartées ni réintégrées.
     */
    private function exigerMoisNonFige(ReponseClient $reponse): void
    {
        $reponse->loadMissing('pointContact.site');
        $evaluation = $this->evaluationDuMois($reponse->pointContact->site, $reponse->date_reponse);

        if ($evaluation?->statut->estFigee()) {
            throw new RegleMetierException("L'évaluation de ce mois est « {$evaluation->statut->libelle()} » : ses réponses ne peuvent plus être modifiées.");
        }
    }

    private function evaluationDuMois(Site $site, CarbonInterface $date): ?Evaluation
    {
        return Evaluation::query()
            ->whereBelongsTo($site)
            ->whereHas('periode', fn ($requete) => $requete->where('mois', $date->month)->where('annee', $date->year))
            ->first();
    }
}
