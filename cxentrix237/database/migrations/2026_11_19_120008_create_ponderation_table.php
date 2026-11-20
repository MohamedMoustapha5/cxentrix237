<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Poids d'une dimension dans un module (association PONDERER).
     */
    public function up(): void
    {
        Schema::create('ponderation', function (Blueprint $table) {
            $table->foreignId('id_module')->constrained('module', 'id_module')->cascadeOnDelete();
            $table->foreignId('id_dimension')->constrained('dimension', 'id_dimension')->cascadeOnDelete();
            $table->decimal('poids', 5, 2);
            $table->primary(['id_module', 'id_dimension']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE ponderation ADD CONSTRAINT ck_ponderation_poids CHECK (poids BETWEEN 0 AND 100)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ponderation');
    }
};
