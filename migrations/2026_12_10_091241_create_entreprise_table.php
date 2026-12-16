<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if(Schema::hasTable('entreprise')) return;
        Schema::create('entreprise', function (Blueprint $table) {
            $table->integer('id_entreprise')->default(1);
            $table->string('raison_sociale',150)->unique();
            $table->string('sigle',20)->nullable();
            $table->string('forme_juridique',30);
            $table->string('capital',15,0);
            $table->string('logo_svg',255)->nullable();
            $table->string('logo_png',255)->nullable();
            $table->string('cachet_png',255)->nullable();
            $table->string('signature_png',255)->nullable();
            $table->string('signataire_nom',100);
            $table->string('signataire_qualite',100);
            $table->string('slogan',255)->nullable();
            $table->string('quartier',100);
            $table->string('ville',100);
            $table->string('boite_postale',30)->nullable();
            $table->string('email',150)->nullable();
            $table->string('site_web',150)->nullable();
            $table->string('niu',40);
            $table->string('rccm',40);
            $table->smallInteger('validite_devis_jours')->default(30);
            $table->string('delais',255)->nullable();
            $table->string('modes_paiement',25)->nullable();
            $table->string('penalites_retard',255)->nullable();

            $table->check("id_entreprise = 1");
            $table->check("capital >= 0");
            $table->check("validite_devis_jours > 0");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('entreprise');
    }
};
