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
        if(Schema::hasTable('telephone')) return;
        Schema::create('telephone', function (Blueprint $table) {
            $table->increments('id_telephone');
            $table->string('numero',20);
            $table->integer('id_entreprise');

            $table->foreign('id_entreprise')->references('id_entreprise')->on('entreprise')->onDelete('cascade');

            // Format Cameroun : +237 6XX XX XX XX
            $table->check("numero ~ '^\\+237 6[0-9]{2} [0-9]{2} [0-9]{2} [0-9]{2}$'");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telephone');
    }
};
