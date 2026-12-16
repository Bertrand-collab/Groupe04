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
        if(Schema::hasTable('ligne')) return;
        Schema::create('ligne', function (Blueprint $table) {
            $table->increments('id_ligne');
            $table->smallInteger('numero_ordre');
            $table->decimal('quantite',10,2)->nullable();
            $table->decimal('prix_unitaire_applique',14,0);
            $table->integer('id_section');
            $table->integer('id_article');
            $table->foreign('id_section')->references('id_section')->on('section')->onDelete('cascade');
            $table->foreign('id_article')->references('id_article')->on('article');
            $table->unique(['id_section','numero_ordre']);
            $table->check("numero_ordre > 0");
            $table->check("quantite IS NULL OR quantite > 0");
            $table->check("prix_unitaire_applique > 0");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ligne');
    }
};
