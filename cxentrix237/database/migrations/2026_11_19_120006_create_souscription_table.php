<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Module activé pour un client (association SOUSCRIRE).
     */
    public function up(): void
    {
        Schema::create('souscription', function (Blueprint $table) {
            $table->foreignId('id_client')->constrained('client', 'id_client')->cascadeOnDelete();
            $table->foreignId('id_module')->constrained('module', 'id_module')->cascadeOnDelete();
            $table->date('date_activation');
            $table->boolean('actif')->default(true);
            $table->primary(['id_client', 'id_module']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('souscription');
    }
};
