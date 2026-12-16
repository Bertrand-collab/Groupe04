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
        if(schema::hasTable('article')){
            return;
        }

        Schema::create('article', function (Blueprint $table) {
            $table->increments('id_article');
            $table->string('reference',30)->unique();
            $table->string('designation',200)->unique();
            $table->decimal('prix_unitaire_ht',14,0);
            $table->boolean('actif')->default(true);
            $table->integer('id_unite');
            $table->integer('id_famille');
            $table->foreign('id_famille')->references('id_famille')->on('famille');
            $table->foreign('id_unite')->references('id_unite')->on('unite');
            $table->check("prix_unitaire_ht > 0");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('article');
    }
};
