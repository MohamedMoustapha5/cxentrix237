<?php

use App\Enums\Statut;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Score figé d'une dimension pour une évaluation (association OBTENIR).
     */
    public function up(): void
    {
        Schema::create('score_dimension', function (Blueprint $table) {
            $table->foreignId('id_evaluation')->constrained('evaluation', 'id_evaluation')->cascadeOnDelete();
            $table->foreignId('id_dimension')->constrained('dimension', 'id_dimension')->cascadeOnDelete();
            $table->decimal('score', 5, 2);
            $table->enum('statut', array_column(Statut::cases(), 'value'));
            $table->primary(['id_evaluation', 'id_dimension']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('score_dimension');
    }
};
