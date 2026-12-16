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
        if(Schema::hasTable('ligne_mo')) return;
        Schema::create('ligne_mo', function (Blueprint $table) {
            $table->integer('id_ligne')->primary();
            $table->decimal('nb_jours',6,2);
            $table->smallInteger('nb_personnes');
            $table->foreign('id_ligne')->references('id_ligne')->on('ligne')->onDelete('cascade');
            $table->check("nb_jours > 0");
            $table->check("nb_personnes > 0");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ligne_mo');
    }
};
