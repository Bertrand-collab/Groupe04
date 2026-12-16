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
        if(Schema::hasTable('facture')) return;
        Schema::create('facture', function (Blueprint $table) {
            $table->integer('id_document')->primary();
            $table->string('statut_facture',19)->default('BROUILLON');
            $table->integer('id_devis_origine')->nullable();

            $table->foreign('id_document')->references('id_document')->on('document')->onDelete('cascade');
            $table->foreign('id_devis_origine')->references('id_document')->on('devis')->onDelete('no action');

            $table->check("statut_facture IN ('BROUILLON','EMISE','PARTIELLEMENT_PAYEE','PAYEE','ANNULEE_PAR_AVOIR')");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('facture');
    }
};
