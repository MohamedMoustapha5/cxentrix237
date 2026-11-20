<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mois de référence d'une évaluation.
     */
    public function up(): void
    {
        Schema::create('periode', function (Blueprint $table) {
            $table->id('id_periode');
            $table->unsignedTinyInteger('mois');
            $table->unsignedSmallInteger('annee');
            $table->unsignedTinyInteger('trimestre');
            $table->unique(['mois', 'annee'], 'uq_periode');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE periode ADD CONSTRAINT ck_periode_mois CHECK (mois BETWEEN 1 AND 12)');
            DB::statement('ALTER TABLE periode ADD CONSTRAINT ck_periode_trimestre CHECK (trimestre BETWEEN 1 AND 4)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('periode');
    }
};
