<?php

use App\Enums\StatutEvaluation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Campagne d'évaluation d'un site sur une période (une seule par site et par mois).
     */
    public function up(): void
    {
        Schema::create('evaluation', function (Blueprint $table) {
            $table->id('id_evaluation');
            $table->enum('statut', array_column(StatutEvaluation::cases(), 'value'))->default(StatutEvaluation::Brouillon->value)->index('ix_evaluation_statut');
            $table->decimal('score_global', 5, 2)->nullable();
            $table->date('date_ouverture')->nullable();
            $table->date('date_cloture')->nullable();
            $table->foreignId('id_site')->constrained('site', 'id_site')->restrictOnDelete();
            $table->foreignId('id_periode')->constrained('periode', 'id_periode')->restrictOnDelete();
            $table->foreignId('id_utilisateur')->constrained('utilisateur', 'id_utilisateur')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['id_site', 'id_periode'], 'uq_evaluation_site_periode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation');
    }
};
