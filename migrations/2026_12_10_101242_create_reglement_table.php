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
        if(Schema::hasTable('reglement')) return;
        Schema::create('reglement', function (Blueprint $table) {
            $table->increments('id_reglement');
            $table->date('date_reglement');
            $table->decimal('montant',14,0);
            $table->string('mode_paiement',12);
            $table->string('reference',60)->nullable();
            $table->integer('id_facture');

            $table->foreign('id_facture')->references('id_document')->on('facture')->onDelete('on action');

            $table->check("montant > 0");
            $table->check("mode_reglement IN ('ESPECES','VIREMENT','CHEQUE','MOBILE_MONEY')");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reglement');
    }
};
