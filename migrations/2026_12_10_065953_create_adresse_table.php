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
        if(Schema::hasTable('adresse')){
            return;
        }

        Schema::create('adresse', function (Blueprint $table) {
            $table->increments('id_adresse');
            $table->string('type_adresse',18);
            $table->string('quartier',100);
            $table->string('ville',100);
            $table->string('complement',150);
            $table->integer('id_client');

            $table->foreign('id_client')->references('id_client')->on('client');

            $table->check("type_adresse IN ('FACTURE','CHANTIER_LIVRAISON')");
          
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('adresse');
    }
};
