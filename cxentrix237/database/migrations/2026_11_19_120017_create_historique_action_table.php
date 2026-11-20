<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Journal des changements de statut d'une action corrective.
     */
    public function up(): void
    {
        Schema::create('historique_action', function (Blueprint $table) {
            $table->id('id_historique');
            $table->string('ancien_statut', 20)->nullable();
            $table->string('nouveau_statut', 20);
            $table->text('commentaire')->nullable();
            $table->dateTime('date_modif')->useCurrent();
            $table->foreignId('id_action')->constrained('action_corrective', 'id_action')->restrictOnDelete();
            $table->foreignId('id_utilisateur')->nullable()->constrained('utilisateur', 'id_utilisateur')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historique_action');
    }
};
