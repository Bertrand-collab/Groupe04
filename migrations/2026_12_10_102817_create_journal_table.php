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
        if(Schema::hasTable('journal')) return;
        Schema::create('journal', function (Blueprint $table) {
            $table->bigIncrements('id_journal');
            $table->string('action',11);
            $table->string('type_objet',30);
            $table->integer('id_objet');
            $table->timestamp('date_heure')->useCurrent();

            $table->foreign('id_utilisateur')->references('id_utlisateur')->on('utilisateur')->onDelete('no action');

            $table->check("action IN ('CREATION','EMISSION','SUPPRESION')");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journal');
    }
};
