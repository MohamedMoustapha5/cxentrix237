<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\StatutAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ChangerStatutActionRequest;
use App\Http\Requests\Api\V1\EnregistrerActionRequest;
use App\Http\Resources\ActionCorrectiveResource;
use App\Models\ActionCorrective;
use App\Models\Client;
use App\Models\Evaluation;
use App\Models\Indicateur;
use App\Models\Utilisateur;
use App\Services\PlanActionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Écran « Plan d'action » (CDC §8.2 écran 5, UC10) : liste filtrable par statut, responsable
 * et échéance, indicateurs d'avancement, création, modification, changements de statut, historique.
 */
class PlanActionController extends Controller
{
    public const ECHEANCES = ['depassee', '7_jours', '30_jours'];

    public function __construct(private PlanActionService $planAction) {}

    public function index(Request $request, Client $client): AnonymousResourceCollection
    {
        Gate::authorize('view', $client);

        $filtres = $request->validate([
            'site' => ['nullable', 'integer', Rule::exists('site', 'id_site')->where('id_client', $client->id_client)],
            'statut' => ['nullable', Rule::in([...array_column(StatutAction::cases(), 'value'), 'ouvertes'])],
            'responsable' => ['nullable', 'integer'],
            'echeance' => ['nullable', Rule::in(self::ECHEANCES)],
        ]);

        $base = $this->actionsVisibles($request->user(), $client, $filtres['site'] ?? null);
        $parStatut = (clone $base)->toBase()->selectRaw('statut, count(*) as total')->groupBy('statut')->pluck('total', 'statut');

        $actions = (clone $base)
            ->when($filtres['statut'] ?? null, fn (Builder $requete, string $statut) => $statut === 'ouvertes'
                ? $requete->whereNotIn('statut', PlanActionService::STATUTS_FINAUX)
                : $requete->where('statut', $statut))
            ->when($filtres['responsable'] ?? null, fn (Builder $requete, mixed $id) => $requete->where('id_responsable', (int) $id))
            ->when($filtres['echeance'] ?? null, fn (Builder $requete, string $echeance) => match ($echeance) {
                'depassee' => $requete->enRetard(),
                '7_jours', '30_jours' => $requete->whereNotIn('statut', [...PlanActionService::STATUTS_FINAUX, StatutAction::Realisee])
                    ->whereBetween('echeance', [today()->toDateString(), today()->addDays($echeance === '7_jours' ? 7 : 30)->toDateString()]),
            })
            ->with(['indicateur', 'responsable', 'evaluation.periode', 'evaluation.site'])
            ->orderByRaw('case when statut in (?, ?) then 1 else 0 end', [StatutAction::Verifiee->value, StatutAction::Annulee->value])
            ->orderBy('echeance')
            ->paginate(50)
            ->withQueryString();

        $nonAnnulees = $parStatut->except(StatutAction::Annulee->value)->sum();

        return ActionCorrectiveResource::collection($actions)->additional([
            'avancement' => [
                'par_statut' => collect(StatutAction::cases())->map(fn (StatutAction $statut): array => [
                    'code' => $statut->value,
                    'libelle' => $statut->libelle(),
                    'total' => (int) ($parStatut[$statut->value] ?? 0),
                ])->all(),
                'total' => (int) $nonAnnulees,
                'en_retard' => (clone $base)->enRetard()->count(),
                'taux_verifiees' => $nonAnnulees > 0 ? round(($parStatut[StatutAction::Verifiee->value] ?? 0) / $nonAnnulees * 100, 1) : null,
            ],
            'responsables' => Utilisateur::where('id_client', $client->id_client)
                ->where('actif', true)
                ->whereNotIn('role', [Role::SuperAdmin, Role::Consultant])
                ->orderBy('nom')
                ->get()
                ->map(fn (Utilisateur $u): array => ['id' => $u->id_utilisateur, 'nom_complet' => $u->nomComplet(), 'role' => $u->role->libelle()])
                ->all(),
            'indicateurs' => Indicateur::actifs()
                ->whereIn('id_module', $client->modules()->select('module.id_module'))
                ->orderBy('ordre')
                ->get()
                ->map(fn (Indicateur $indicateur): array => ['id' => $indicateur->id_indicateur, 'code' => $indicateur->code, 'libelle' => $indicateur->libelle])
                ->all(),
            'evaluations' => $request->user()->can(Permission::GererPlanAction->value)
                ? Evaluation::publiees()
                    ->whereHas('site', fn ($requete) => $requete->whereBelongsTo($client))
                    ->with(['periode', 'site'])
                    ->get()
                    ->sortByDesc(fn (Evaluation $e): int => $e->periode->annee * 100 + $e->periode->mois)
                    ->map(fn (Evaluation $e): array => ['id' => $e->id_evaluation, 'libelle' => "{$e->site->nom_site} — {$e->periode->libelle()}", 'id_site' => $e->id_site])
                    ->values()->all()
                : [],
        ]);
    }

    public function show(ActionCorrective $action): ActionCorrectiveResource
    {
        Gate::authorize('view', $action);

        return new ActionCorrectiveResource($this->charger($action));
    }

    public function store(EnregistrerActionRequest $request): JsonResponse
    {
        $action = $this->planAction->creer($request->evaluation(), $request->safe()->except('id_evaluation'), $request->user());

        return (new ActionCorrectiveResource($this->charger($action)))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(EnregistrerActionRequest $request, ActionCorrective $action): ActionCorrectiveResource
    {
        $this->planAction->modifier($action, $request->validated(), $request->user());

        return new ActionCorrectiveResource($this->charger($action->refresh()));
    }

    public function changerStatut(ChangerStatutActionRequest $request, ActionCorrective $action): ActionCorrectiveResource
    {
        $this->planAction->appliquer(
            $action,
            $request->validated('transition'),
            $request->user(),
            $request->validated('commentaire'),
            $request->validated('echeance'),
        );

        return new ActionCorrectiveResource($this->charger($action->refresh()));
    }

    /**
     * Actions du client que l'utilisateur peut voir : toutes pour RTA et managers,
     * seulement les siennes pour un responsable d'action.
     *
     * @return Builder<ActionCorrective>
     */
    private function actionsVisibles(Utilisateur $utilisateur, Client $client, ?int $idSite): Builder
    {
        return ActionCorrective::query()
            ->whereHas('evaluation.site', fn (Builder $requete) => $requete->whereBelongsTo($client)->when($idSite, fn (Builder $sites) => $sites->whereKey($idSite)))
            ->when($utilisateur->role === Role::ResponsableAction, fn (Builder $requete) => $requete->where('id_responsable', $utilisateur->id_utilisateur));
    }

    private function charger(ActionCorrective $action): ActionCorrective
    {
        return $action->load([
            'indicateur',
            'responsable',
            'createur',
            'evaluation.periode',
            'evaluation.site',
            'historique' => fn ($requete) => $requete->with('utilisateur')->orderByDesc('date_modif')->orderByDesc('id_historique'),
        ]);
    }
}
