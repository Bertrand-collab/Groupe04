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
        if(Schema::hastable('compte_paiement')) return;
        Schema::create('compte_paiement', function (Blueprint $table) {
            $table->increments('id_compte');
            $table->string('type_compte',12);
            $table->string('etablissement',100);
            $table->string('numero_compte',40);
            $table->integer('id_entreprise');

            $table->foreign('id_entreprise')->references('id_entreprise')->on('enterprise')->onDelete('cascade');

            $table->check("type_compte IN ('BANQUE','MOBILE MONEY')");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('compte_paiement');
    }
};
