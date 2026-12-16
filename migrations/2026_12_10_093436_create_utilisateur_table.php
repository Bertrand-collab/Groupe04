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
        if(Schema::hastable('utilisateur')) return;
        Schema::create('utilisateur', function (Blueprint $table) {
            $table->increments('id_utlisateur');
            $table->string('login',50)->unique();
            $table->string('mot_de_passe_hash',255);
            $table->string('nom_complet',100);
            $table->string('role',14);
            $table->boolean('actif')->default(true);

            $table->check("role IN ('ADMINISTRATEUR','COMMERCIAL','COMPATBLE')");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('utilisateur');
    }
};
