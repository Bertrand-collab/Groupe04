<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            EntrepriseSeeder::class,
            UtilisateurSeeder::class,
            TauxTvaSeeder::class,
            UniteSeeder::class,
            FamilleSeeder::class,
            CompteurSeeder::class,
        ]);
    }
}
