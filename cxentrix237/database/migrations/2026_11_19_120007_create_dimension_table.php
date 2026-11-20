<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Une des 5 dimensions du socle RTA (D1 à D5).
     */
    public function up(): void
    {
        Schema::create('dimension', function (Blueprint $table) {
            $table->id('id_dimension');
            $table->char('code_dimension', 2)->unique();
            $table->string('libelle', 80);
            $table->decimal('poids_defaut', 5, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dimension');
    }
};
