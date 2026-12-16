<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

class UniteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
       DB::statement('TRUNCATE TABLE unite RESTART IDENTITY CASCADE');
       DB::table('unite')->insert([
        ['libelle'=>'unité','code_unite'=>'U'],// 1 PC, 2 imprimantes , 1 switch
        ['libelle'=>'Licence','code_unite'=>'Lic'],// 5 licences windows , 1 licence antivirus
        ['libelle'=>'Poste','code_unite'=>'Poste'],// Installation reseau pour 10 postes
        ['libelle'=>'Heure','code_unite'=>'H'],// Maintenance, assistance, dépannage
        ['libelle'=>'Jour','code_unite'=>'J'],// Format, developpement
        ['libelle'=>'Mois','code_unite'=>'Mois'],//Contrat de maintenance mensuel
        ['libelle'=>'Forfait','code_unite'=>'Forf'], //Developpement d'un site, d'une appli
        ['libelle'=>'Lot','code_unite'=>'Lot'],// Lot de câbles, lot d'accessoires
       ]);
    }
}
