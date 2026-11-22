<?php

namespace Database\Seeders;

use App\Enums\StatutAction;
use App\Models\ActionCorrective;
use App\Models\Utilisateur;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Historique plausible des actions de démonstration (création, démarrage, réalisation, vérification,
 * retard, annulation), pour que leur fiche montre le suivi complet de l'UC10.
 * Ne complète que les actions sans historique : peut être relancé sans doublon.
 */
class DemoHistoriqueActionsSeeder extends Seeder
{
    public function run(): void
    {
        $consultant = Utilisateur::where('email', 'consultant@cxentrix237.test')->first();
        $responsable = Utilisateur::where('email', 'responsable@doualair.test')->first();

        if ($consultant === null || $responsable === null) {
            return;
        }

        $actions = ActionCorrective::whereDoesntHave('historique')
            ->whereHas('evaluation.site', fn ($requete) => $requete->where('nom_site', 'Salon VIP DOUALAIR'))
            ->with('evaluation.periode')
            ->get();

        foreach ($actions as $action) {
            $echeance = CarbonImmutable::parse($action->echeance);
            $creation = $echeance->subDays(20)->setTime(10, 0);
            $lignes = [[null, StatutAction::AFaire, "Créée lors de l'évaluation {$action->evaluation->periode->libelle()}.", $creation, $consultant]];

            match ($action->statut) {
                StatutAction::Verifiee => array_push(
                    $lignes,
                    [StatutAction::AFaire, StatutAction::EnCours, null, $creation->addDays(3), $responsable],
                    [StatutAction::EnCours, StatutAction::Realisee, 'Action réalisée ; photos transmises au manager.', CarbonImmutable::parse($action->date_cloture)->subDay()->setTime(16, 0), $responsable],
                    [StatutAction::Realisee, StatutAction::Verifiee, 'Amélioration constatée lors du passage du consultant.', CarbonImmutable::parse($action->date_cloture)->setTime(11, 0), $consultant],
                ),
                StatutAction::EnRetard => $lignes[] = [StatutAction::AFaire, StatutAction::EnRetard, "Échéance du {$echeance->format('d/m/Y')} dépassée (passage automatique).", $echeance->addDay()->setTime(0, 30), null],
                StatutAction::Annulee => $lignes[] = [StatutAction::AFaire, StatutAction::Annulee, $action->motif ?? 'Action devenue sans objet.', $echeance->subDays(5)->setTime(9, 0), $consultant],
                default => null,
            };

            foreach ($lignes as [$ancien, $nouveau, $commentaire, $date, $auteur]) {
                $action->historique()->create([
                    'ancien_statut' => $ancien?->value,
                    'nouveau_statut' => $nouveau->value,
                    'commentaire' => $commentaire,
                    'date_modif' => $date,
                    'id_utilisateur' => $auteur?->id_utilisateur,
                ]);
            }
        }
    }
}
