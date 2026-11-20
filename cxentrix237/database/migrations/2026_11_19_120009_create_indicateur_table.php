<?php

use App\Enums\CleSatisfaction;
use App\Enums\SensIndicateur;
use App\Enums\TypeIndicateur;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mesure élémentaire d'un module.
     */
    public function up(): void
    {
        Schema::create('indicateur', function (Blueprint $table) {
            $table->id('id_indicateur');
            $table->string('code', 20);
            $table->string('libelle', 200);
            $table->enum('type', array_column(TypeIndicateur::cases(), 'value'));
            $table->enum('sens', array_column(SensIndicateur::cases(), 'value'))->default(SensIndicateur::Normal->value);
            $table->string('unite', 20)->nullable();
            $table->decimal('objectif', 8, 2)->nullable();
            $table->decimal('seuil', 5, 2)->default(55);
            $table->decimal('poids', 5, 2)->default(1);
            $table->string('source', 40)->nullable();
            $table->enum('cle_satisfaction', array_column(CleSatisfaction::cases(), 'value'))->nullable();
            $table->boolean('actif')->default(true);
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->foreignId('id_module')->constrained('module', 'id_module')->restrictOnDelete();
            $table->foreignId('id_dimension')->constrained('dimension', 'id_dimension')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['id_module', 'code'], 'uq_indicateur_module_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indicateur');
    }
};
