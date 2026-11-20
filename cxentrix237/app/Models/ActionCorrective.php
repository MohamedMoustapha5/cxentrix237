<?php

namespace App\Models;

use App\Enums\Priorite;
use App\Enums\StatutAction;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Action du plan d'action correctif.
 */
#[Table(name: 'action_corrective', key: 'id_action')]
#[Fillable(['description', 'priorite', 'echeance', 'statut', 'date_cloture', 'motif', 'id_evaluation', 'id_indicateur', 'id_responsable', 'id_createur'])]
class ActionCorrective extends Model
{
    protected $attributes = [
        'statut' => 'A_FAIRE',
    ];

    protected function casts(): array
    {
        return [
            'priorite' => Priorite::class,
            'statut' => StatutAction::class,
            'echeance' => 'date',
            'date_cloture' => 'date',
        ];
    }

    /**
     * Actions en retard : marquées « En retard », ou échéance passée sans réalisation (CDC §7.5).
     * Le passage automatique au statut « En retard » arrive à l'étape 8.
     */
    #[Scope]
    protected function enRetard(Builder $query): Builder
    {
        return $query->where(fn (Builder $requete) => $requete
            ->where('statut', StatutAction::EnRetard)
            ->orWhere(fn (Builder $q) => $q
                ->whereIn('statut', [StatutAction::AFaire, StatutAction::EnCours])
                ->whereDate('echeance', '<', today()->toDateString())));
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class, 'id_evaluation');
    }

    public function indicateur(): BelongsTo
    {
        return $this->belongsTo(Indicateur::class, 'id_indicateur');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'id_responsable');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'id_createur');
    }

    public function historique(): HasMany
    {
        return $this->hasMany(HistoriqueAction::class, 'id_action');
    }
}
