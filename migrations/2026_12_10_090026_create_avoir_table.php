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
        if(Schema::hastable('avoir')) return;
        Schema::create('avoir', function (Blueprint $table) {
            $table->integer('id_document')->primary();
            $table->string('motif',255);
            $table->integer('id_facture_corrigee');

            $table->foreign('id_document')->references('id_document')->onDelete('cascade');
            $table->foreign('id_facture_corigee')->references('id_document')->on('facture')->onDelete('no action');

            $table->check("length(TRIM(BOTH FROM motif)) > 0");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('avoir');
    }
};
