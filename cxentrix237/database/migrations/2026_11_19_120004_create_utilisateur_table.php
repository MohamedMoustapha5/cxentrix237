<?php

use App\Enums\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Personne disposant d'un compte. id_client est NULL pour le personnel RTA.
     */
    public function up(): void
    {
        Schema::create('utilisateur', function (Blueprint $table) {
            $table->id('id_utilisateur');
            $table->string('nom', 80);
            $table->string('prenom', 80);
            $table->string('email', 150)->unique();
            $table->string('mot_de_passe');
            $table->enum('role', array_column(Role::cases(), 'value'));
            $table->boolean('actif')->default(true);
            $table->unsignedTinyInteger('tentatives_echouees')->default(0);
            $table->dateTime('bloque_jusqua')->nullable();
            $table->dateTime('derniere_connexion')->nullable();
            $table->foreignId('id_client')->nullable()->constrained('client', 'id_client')->nullOnDelete();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('utilisateur');
    }
};
