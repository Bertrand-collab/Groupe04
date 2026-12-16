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
        if(schema::hastable('famille')) return;
        Schema::create('famille', function (Blueprint $table) {
            $table->increments('id_famille');
            $table->string('code_famille',20)->unique();
            $table->string('libelle',80)->unique();
            $table->string('type_famille',11);
            $table->check("type_famille IN ('FOURNITURE','PRESTATION','MAIN_OEUVRE')");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('famille');
    }
};
