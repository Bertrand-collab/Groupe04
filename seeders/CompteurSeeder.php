<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

class CompteurSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::statement('TRUNCATE TABLE compteur RESTART IDENTITY CASCADE');
        DB::table('compteur')->insert([
            ['type_document'=>'DEVIS','annee'=>2026,'dernier_numero'=> 0],
            ['type_document'=>'FACTURE','annee'=>2026,'dernier_numero'=> 0],
            ['type_document'=>'AVOIR','annee'=>2026,'dernier_numero'=> 0],
        ]);
    }
}
