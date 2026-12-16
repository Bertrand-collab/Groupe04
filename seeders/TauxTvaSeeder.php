<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

class TauxTvaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //TRUNCATE = vide la table complètement, même si delete ne marche pas
        DB::statement('TRUNCATE TABLE taux_tva RESTART IDENTITY CASCADE');
        DB::table('taux_tva')->insert([
            ['date_effet'=>'2026-01-01','taux'=>19.25],
            ['date_effet'=>'2026-01-02','taux'=>0],
        ]);
    }
}
