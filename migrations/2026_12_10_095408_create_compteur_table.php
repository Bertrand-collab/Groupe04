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
        if(schema::hasTable('compteur')) return;
        Schema::create('compteur', function (Blueprint $table) {
            $table->string('type_document',7);
            $table->smallInteger('annee');
            $table->integer('dernier_numero')->default(0);

            $table->primary(['type_document','annee']);
            $table->check("type_document IN ('DEVIS','FACTURE','AVOIR')");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('compteur');
    }
};
