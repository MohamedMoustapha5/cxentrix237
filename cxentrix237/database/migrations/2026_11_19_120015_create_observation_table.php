<?php

use App\Enums\TypeObservation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Constat, point fort ou recommandation d'une évaluation.
     */
    public function up(): void
    {
        Schema::create('observation', function (Blueprint $table) {
            $table->id('id_observation');
            $table->enum('type_obs', array_column(TypeObservation::cases(), 'value'));
            $table->text('texte');
            $table->dateTime('date_creation')->useCurrent();
            $table->foreignId('id_evaluation')->constrained('evaluation', 'id_evaluation')->restrictOnDelete();
            $table->foreignId('id_indicateur')->nullable()->constrained('indicateur', 'id_indicateur')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('observation');
    }
};
