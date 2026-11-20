<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lieu évalué (ex. salon VIP).
     */
    public function up(): void
    {
        Schema::create('site', function (Blueprint $table) {
            $table->id('id_site');
            $table->string('nom_site', 150);
            $table->string('ville', 80);
            $table->string('adresse')->nullable();
            $table->foreignId('id_client')->constrained('client', 'id_client')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site');
    }
};
