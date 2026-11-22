<?php

namespace App\Services;

use App\Enums\Permission;
use App\Enums\Priorite;
use App\Enums\StatutAction;
use App\Exceptions\RegleMetierException;
use App\Models\ActionCorrective;
use App\Models\Evaluation;
use App\Models\Utilisateur;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Plan d'action correctif (CDC §7.5, UC10, dossier de modélisation figure 13).
 *
 * À faire → En cours → Réalisée → Vérifiée, avec « En retard » automatique à l'échéance,
 * contrôle négatif (retour En cours) et annulation motivée. Seul le personnel RTA vérifie,
 * refuse ou annule. Chaque changement est tracé dans l'historique (date, auteur, commentaire)
 * et l'évaluation ouverte du mois d'échéance est recalculée (dimension D5).
 */
class PlanActionService
{
    /**
     * Transitions : états de départ, état d'arrivée, qui peut la déclencher
     * (« execution » : responsable de l'action, manager du client ou RTA ; « verification » : RTA),
     * et ce qu'elle exige (commentaire ou nouvelle échéance).
     */
    public const TRANSITIONS = [
        'demarrer' => [
            'libelle' => 'Démarrer',
            'depuis' => [StatutAction::AFaire],
            'vers' => StatutAction::EnCours,
            'acteur' => 'execution',
        ],
        'realiser' => [
            'libelle' => 'Déclarer réalisée',
            'depuis' => [StatutAction::EnCours, StatutAction::EnRetard],
            'vers' => StatutAction::Realisee,
            'acteur' => 'execution',
            'commentaire' => 'Preuve de réalisation (ce qui a été fait, photo ou document disponible…)',
        ],
        'replanifier' => [
            'libelle' => 'Nouvelle échéance',
            'depuis' => [StatutAction::EnRetard],
            'vers' => StatutAction::EnCours,
            'acteur' => 'execution',
            'echeance' => true,
            'commentaire' => 'Raison du report',
        ],
        'verifier' => [
            'libelle' => 'Vérifier (amélioration constatée)',
            'depuis' => [StatutAction::Realisee],
            'vers' => StatutAction::Verifiee,
            'acteur' => 'verification',
        ],
        'refuser' => [
            'libelle' => 'Contrôle négatif',
            'depuis' => [StatutAction::Realisee],
            'vers' => StatutAction::EnCours,
            'acteur' => 'verification',
            'commentaire' => 'Motif du contrôle négatif',
        ],
        'annuler' => [
            'libelle' => 'Annuler',
            'depuis' => [StatutAction::AFaire, StatutAction::EnCours, StatutAction::EnRetard],
            'vers' => StatutAction::Annulee,
            'acteur' => 'verification',
            'commentaire' => 'Motif de l’annulation',
        ],
    ];

    public const STATUTS_FINAUX = [StatutAction::Verifiee, StatutAction::Annulee];

    public function __construct(private CalculEvaluationService $calcul) {}

    /**
     * @param  array{description: string, priorite: string, echeance: string, id_responsable: int, id_indicateur?: ?int}  $donnees
     */
    public function creer(Evaluation $evaluation, array $donnees, Utilisateur $auteur): ActionCorrective
    {
        return DB::transaction(function () use ($evaluation, $donnees, $auteur): ActionCorrective {
            $action = $evaluation->actionsCorrectives()->create([
                ...$donnees,
                'statut' => StatutAction::AFaire,
                'id_createur' => $auteur->id_utilisateur,
            ]);

            $this->tracer($action, null, StatutAction::AFaire, "Créée depuis l'évaluation {$evaluation->periode->libelle()}.", $auteur);

            return $action;
        });
    }

    /**
     * Modifie description, priorité, responsable ou échéance d'une action en cours de traitement ;
     * les changements sont résumés dans l'historique.
     *
     * @param  array{description: string, priorite: string, echeance: string, id_responsable: int, id_indicateur?: ?int}  $donnees
     */
    public function modifier(ActionCorrective $action, array $donnees, Utilisateur $auteur): void
    {
        if (in_array($action->statut, self::STATUTS_FINAUX, true)) {
            throw new RegleMetierException("Une action « {$action->statut->libelle()} » ne peut plus être modifiée.");
        }

        $ancienneEcheance = $action->echeance->toImmutable();
        $action->fill($donnees);
        $changements = $this->resumerChangements($action);

        if ($changements === []) {
            return;
        }

        DB::transaction(function () use ($action, $changements, $auteur): void {
            $action->save();
            $this->tracer($action, $action->statut, $action->statut, 'Modification : '.implode(' ; ', $changements).'.', $auteur);
        });

        $this->recalculerD5($action, $ancienneEcheance);
    }

    /**
     * @return list<string> transitions que cet utilisateur peut déclencher maintenant
     */
    public function transitionsPossibles(ActionCorrective $action, Utilisateur $utilisateur): array
    {
        return array_keys(array_filter(
            self::TRANSITIONS,
            fn (array $transition): bool => in_array($action->statut, $transition['depuis'], true) && $this->autorise($transition['acteur'], $action, $utilisateur),
        ));
    }

    /**
     * @throws RegleMetierException transition inconnue ou impossible depuis le statut actuel
     * @throws AuthorizationException utilisateur non habilité
     */
    public function appliquer(ActionCorrective $action, string $nom, Utilisateur $utilisateur, ?string $commentaire = null, ?string $echeance = null): void
    {
        $transition = self::TRANSITIONS[$nom] ?? throw new RegleMetierException("Transition « {$nom} » inconnue.");

        if (! in_array($action->statut, $transition['depuis'], true)) {
            throw new RegleMetierException(sprintf(
                'Une action « %s » ne peut pas passer « %s ».',
                $action->statut->libelle(),
                $transition['vers']->libelle(),
            ));
        }

        if (! $this->autorise($transition['acteur'], $action, $utilisateur)) {
            throw new AuthorizationException($transition['acteur'] === 'verification'
                ? 'Seul un consultant RTA peut vérifier, refuser ou annuler une action.'
                : 'Seuls le responsable de l’action, le manager du client et l’équipe RTA peuvent la faire avancer.');
        }

        $ancien = $action->statut;
        $ancienneEcheance = $action->echeance->toImmutable();

        DB::transaction(function () use ($action, $transition, $nom, $utilisateur, $commentaire, $echeance, $ancien): void {
            $action->statut = $transition['vers'];
            $action->date_cloture = $nom === 'verifier' ? today() : ($transition['vers'] === StatutAction::Annulee ? null : $action->date_cloture);

            if ($nom === 'annuler') {
                $action->motif = $commentaire;
            }
            if ($nom === 'replanifier') {
                $commentaire = trim("Nouvelle échéance : {$this->date($echeance)} (au lieu du {$this->date($action->echeance)}). ".($commentaire ?? ''));
                $action->echeance = $echeance;
            }

            $action->save();
            $this->tracer($action, $ancien, $transition['vers'], $commentaire, $utilisateur);
        });

        $this->recalculerD5($action, $ancienneEcheance);
    }

    /**
     * Tâche quotidienne (UC10, *a) : une action non réalisée à son échéance passe « En retard ».
     *
     * @return int nombre d'actions passées en retard
     */
    public function marquerEnRetard(): int
    {
        $actions = ActionCorrective::query()
            ->whereIn('statut', [StatutAction::AFaire, StatutAction::EnCours])
            ->whereDate('echeance', '<', today()->toDateString())
            ->get();

        foreach ($actions as $action) {
            DB::transaction(function () use ($action): void {
                $ancien = $action->statut;
                $action->forceFill(['statut' => StatutAction::EnRetard])->save();
                $this->tracer($action, $ancien, StatutAction::EnRetard, "Échéance du {$this->date($action->echeance)} dépassée (passage automatique).", null);
            });
        }

        return $actions->count();
    }

    private function autorise(string $acteur, ActionCorrective $action, Utilisateur $utilisateur): bool
    {
        if ($acteur === 'verification') {
            return $utilisateur->role->autorise(Permission::VerifierActions);
        }

        return $action->id_responsable === $utilisateur->id_utilisateur
            || $utilisateur->role->autorise(Permission::GererPlanAction);
    }

    private function tracer(ActionCorrective $action, ?StatutAction $ancien, StatutAction $nouveau, ?string $commentaire, ?Utilisateur $auteur): void
    {
        $action->historique()->create([
            'ancien_statut' => $ancien?->value,
            'nouveau_statut' => $nouveau->value,
            'commentaire' => filled($commentaire) ? $commentaire : null,
            'date_modif' => now(),
            'id_utilisateur' => $auteur?->id_utilisateur,
        ]);
    }

    /**
     * @return list<string>
     */
    private function resumerChangements(ActionCorrective $action): array
    {
        $changements = [];

        if ($action->isDirty('description')) {
            $changements[] = 'description reformulée';
        }
        if ($action->isDirty('priorite')) {
            $avant = $action->getOriginal('priorite');
            $changements[] = 'priorité '.($avant instanceof Priorite ? $avant : Priorite::from($avant))->libelle().' → '.$action->priorite->libelle();
        }
        if ($action->isDirty('echeance')) {
            $changements[] = "échéance {$this->date($action->getOriginal('echeance'))} → {$this->date($action->echeance)}";
        }
        if ($action->isDirty('id_responsable')) {
            $changements[] = 'responsable '.(Utilisateur::find($action->getOriginal('id_responsable'))?->nomComplet() ?? '—').' → '.Utilisateur::findOrFail($action->id_responsable)->nomComplet();
        }
        if ($action->isDirty('id_indicateur')) {
            $changements[] = 'indicateur modifié';
        }

        return $changements;
    }

    /**
     * D5 compte les actions échues dans le mois : recalcul des évaluations ouvertes concernées.
     */
    private function recalculerD5(ActionCorrective $action, CarbonImmutable $ancienneEcheance): void
    {
        $site = $action->evaluation()->with('site')->first()->site;
        $this->calcul->recalculerSiOuverte($site, $ancienneEcheance);

        if (! $action->echeance->isSameMonth($ancienneEcheance)) {
            $this->calcul->recalculerSiOuverte($site, $action->echeance);
        }
    }

    private function date(mixed $date): string
    {
        return CarbonImmutable::parse($date)->format('d/m/Y');
    }
}
