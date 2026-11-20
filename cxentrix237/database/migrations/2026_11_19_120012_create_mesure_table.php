<?php

use App\Enums\Statut;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Valeur d'un indicateur dans une évaluation (association MESURER).
     */
    public function up(): void
    {
        Schema::create('mesure', function (Blueprint $table) {
            $table->foreignId('id_evaluation')->constrained('evaluation', 'id_evaluation')->cascadeOnDelete();
            $table->foreignId('id_indicateur')->constrained('indicateur', 'id_indicateur')->cascadeOnDelete();
            $table->decimal('valeur', 10, 2)->nullable();
            $table->unsignedTinyInteger('note')->nullable();
            $table->boolean('non_applicable')->default(false);
            $table->decimal('score', 5, 2)->nullable();
            $table->enum('statut', array_column(Statut::cases(), 'value'))->nullable();
            $table->dateTime('date_saisie')->useCurrent();
            $table->foreignId('id_saisi_par')->nullable()->constrained('utilisateur', 'id_utilisateur')->nullOnDelete();
            $table->primary(['id_evaluation', 'id_indicateur']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE mesure ADD CONSTRAINT ck_mesure_note CHECK (note BETWEEN 0 AND 4)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mesure');
    }
};
