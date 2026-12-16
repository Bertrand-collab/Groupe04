<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Enterprise;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UtilisateurSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::statement('TRUNCATE TABLE utilisateur RESTART IDENTITY CASCADE');
        DB::table('utilisateur')->insert([
            'login'=>'admin123',
            'mot_de_passe_hash' => Hash::make('123456'),
            'nom_complet'=>'Emmanuel Ekoulou',
            'role'=>'ADMINISTRATEUR',
            'actif'=> true,

        ]);
       
    }
}
