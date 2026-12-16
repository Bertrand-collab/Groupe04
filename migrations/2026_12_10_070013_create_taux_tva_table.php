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
        if(Schema::hasTable('taux_tva')){
            return;
        }


        Schema::create('taux_tva', function (Blueprint $table) {
            $table->increments('id_taux');
            $table->decimal('taux',5,2);
            $table->date('date_effet')->unique();
            $table->check("taux >= 0 AND taux <= 100");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('taux_tva');
    }
};
