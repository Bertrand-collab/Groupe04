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
        if(Schema::hastable('section')) return;
        Schema::create('section', function (Blueprint $table) {
            $table->increments('id_section');
            $table->smallInteger('numero_ordre');
            $table->string('titre',150);
            $table->integer('id_document');
            $table->foreign('')->references('id_document')->on('document')->onDelete('cascade');
            $table->unique(['id_document','numero_ordre']);
            $table->check('numero_ordre > 0');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('section');
    }
};
