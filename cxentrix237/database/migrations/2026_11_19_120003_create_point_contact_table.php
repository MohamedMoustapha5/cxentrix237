<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Point de collecte QR d'un site.
     */
    public function up(): void
    {
        Schema::create('point_contact', function (Blueprint $table) {
            $table->id('id_point');
            $table->string('libelle', 120);
            $table->string('code_qr', 40)->unique();
            $table->boolean('actif')->default(true);
            $table->foreignId('id_site')->constrained('site', 'id_site')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('point_contact');
    }
};
