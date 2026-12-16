<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /*
    Table document existe déjà dans pgAdmin(Nexis_db), on ne la recréé pas
     */
    public function up(): void
    {
        if(Schema::hasTable('document')){
            return;
        }

        Schema::create('document', function (Blueprint $table) {
            $table->increments('id_document');
            $table->string('type_document',7);
            $table->string('numero',20)->unique();
            $table->date('date_creation')->default(DB::raw('CURRENT_DATE'));
            $table->date('date_emission')->nullable();
            $table->string('remise_type',8)->nullable();
            $table->decimal('remise_valeur',14,0)->default(0);
            $table->string('motif_exoneration',255)->nullable();


            
            $table->integer('id_client');
            $table->integer('id_adresse_facturation');
            $table->integer('id_adresse_execution')->nullable();
            $table->integer('id_taux')->nullable();


            //Clés étrangères
            $table->foreign('id_client')->references('id_client')->on('client');
            $table->foreign('id_adresse_facturation')->references('id_adresse')->on('adresse');
            $table->foreign('id_adresse_execution')->references('id_adresse')->on('adresse');
            $table->foreign('id_taux')->references('id_taux')->on('taux_tva');


            // Les CHECK de pgadmin, simplifiés pour Laravel
            $table->check("type_document IN ('DEVIS','FACTURE','AVOIR')");
            $table->check("(numero IS NULL) = (date_emission IS NULL)");
            $table->check("(date_emission IS NULL OR date_emission >= date_creation)");
            $table->check("((remise_type IS NULL AND remise_valeur = 0) OR (remise_type IN ('POURCENT','MONTANT') AND remise_valeur >=0))");
            $table->check("((id_taux IS NOT NULL AND motif_exoneration IS NULL) OR (id_taux IS NULL AND motif_exoneration IS NOT NULL))");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document');
    }
};
