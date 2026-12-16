<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up():void
    {
        if(Schema::hasTable('client')){
            return;
        }
        Schema::create('client', function (Blueprint $table) {

            $table->increments('id_client');
            $table->string('code_client',20);
            $table->string('type_client',8);
            $table->string('nom',150);
            $table->string('niu',40)->nullable();
            $table->string('telephone',20)->nullable();
            $table->string('email',150)->nullable();

            $table->check("type_client IN ('PHYSIQUE','MORALE')");
            $table->check("(type_client = 'PHYSIQUE' OR niu IS NOT NULL)");
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client');
    }
};
