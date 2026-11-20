<?php

use App\Enums\Priorite;
use App\Enums\StatutAction;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Action du plan d'action correctif.
     */
    public function up(): void
    {
        Schema::create('action_corrective', function (Blueprint $table) {
            $table->id('id_action');
            $table->text('description');
            $table->enum('priorite', array_column(Priorite::cases(), 'value'));
            $table->date('echeance');
            $table->enum('statut', array_column(StatutAction::cases(), 'value'))->default(StatutAction::AFaire->value);
            $table->date('date_cloture')->nullable();
            $table->text('motif')->nullable();
            $table->foreignId('id_evaluation')->constrained('evaluation', 'id_evaluation')->restrictOnDelete();
            $table->foreignId('id_indicateur')->nullable()->constrained('indicateur', 'id_indicateur')->nullOnDelete();
            $table->foreignId('id_responsable')->constrained('utilisateur', 'id_utilisateur')->restrictOnDelete();
            $table->foreignId('id_createur')->nullable()->constrained('utilisateur', 'id_utilisateur')->nullOnDelete();
            $table->timestamps();
            $table->index(['statut', 'echeance'], 'ix_action_statut_echeance');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('action_corrective');
    }
};
