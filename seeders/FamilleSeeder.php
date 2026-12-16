<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

class FamilleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::statement('TRUNCATE TABLE famille RESTART IDENTITY CASCADE');
        DB::table('famille')->insert([
            ['code_famille'=>'MAT-INFO','libelle'=>'Materiel informatique','type_famille'=>'FOURNITURE'],
            ['code_famille'=>'LOGICIEL','libelle'=>'Logicel','type_famille'=>'FOURNITURE'],
            ['code_famille'=>'DEV','libelle'=>'Developpement','type_famille'=>'FOURNITURE'],
            ['code_famille'=>'RESEAU','libelle'=>'Réseau','type_famille'=>'PRESTATION'],
            ['code_famille'=>'MAINT','libelle'=>'Maintenance','type_famille'=>'PRESTATION'],
            ['code_famille'=>'FORM','libelle'=>'Formation','type_famille'=>'PRESTATION'],
            ['code_famille'=>'MO','libelle'=>'Main oeuvre','type_famille'=>'MAIN_OEUVRE'],
            

        ]);
    }
}
