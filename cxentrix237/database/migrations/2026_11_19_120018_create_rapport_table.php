<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rapport de direction PDF généré.
     */
    public function up(): void
    {
        Schema::create('rapport', function (Blueprint $table) {
            $table->id('id_rapport');
            $table->string('type_rapport', 30);
            $table->string('fichier');
            $table->dateTime('date_generation')->useCurrent();
            $table->foreignId('id_evaluation')->constrained('evaluation', 'id_evaluation')->restrictOnDelete();
            $table->foreignId('id_utilisateur')->nullable()->constrained('utilisateur', 'id_utilisateur')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rapport');
    }
};
