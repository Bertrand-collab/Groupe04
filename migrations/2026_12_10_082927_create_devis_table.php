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
        if(Schema::hasTable('devis')) return;
        Schema::create('devis', function (Blueprint $table) {
            $table->integer('id_document')->primary();
            $table->smallInteger('duree_validite_jours')->default(30);
            $table->string('statut_devis',9)->default('BROUILLON');

            $table->foreign('id_document')->references('id_document')->on('document')->onDelete('cascade');

            $table->check("duree_validite_jours > 0");
            $table->check("statut_devis IN ('BROUILLON','ENVOYE','ACCEPTE','REFUSE','EXPIRE')");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('devis');
    }
};
