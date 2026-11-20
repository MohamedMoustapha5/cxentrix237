<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Réponse d'un client final via QR Code (CSAT 1-5, NPS 0-10, CES 1-7).
     */
    public function up(): void
    {
        Schema::create('reponse_client', function (Blueprint $table) {
            $table->id('id_reponse');
            $table->unsignedTinyInteger('csat')->nullable();
            $table->unsignedTinyInteger('nps')->nullable();
            $table->unsignedTinyInteger('ces')->nullable();
            $table->text('commentaire')->nullable();
            $table->boolean('consentement')->default(false);
            $table->string('contact', 150)->nullable();
            $table->dateTime('date_reponse')->useCurrent();
            $table->char('empreinte_appareil', 64)->nullable();
            $table->boolean('ecartee')->default(false);
            $table->string('motif_ecart')->nullable();
            $table->dateTime('date_ecart')->nullable();
            $table->foreignId('id_ecartee_par')->nullable()->constrained('utilisateur', 'id_utilisateur')->nullOnDelete();
            $table->foreignId('id_point')->constrained('point_contact', 'id_point')->restrictOnDelete();
            $table->index(['id_point', 'date_reponse'], 'ix_reponse_point_date');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE reponse_client ADD CONSTRAINT ck_reponse_client_csat CHECK (csat BETWEEN 1 AND 5)');
            DB::statement('ALTER TABLE reponse_client ADD CONSTRAINT ck_reponse_client_nps CHECK (nps BETWEEN 0 AND 10)');
            DB::statement('ALTER TABLE reponse_client ADD CONSTRAINT ck_reponse_client_ces CHECK (ces BETWEEN 1 AND 7)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reponse_client');
    }
};
