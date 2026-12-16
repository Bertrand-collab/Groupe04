<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

class EntrepriseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::statement('TRUNCATE TABLE compte_paiement,telephone,entreprise RESTART IDENTITY CASCADE');
        // On vide d'abord pour éviter l'erreur UNIQUE / CHECK id=1 si on relances db:seed 2 fois
        DB::table('compte_paiement')->delete();
        DB::table('telephone')->delete();
        DB::table('entreprise')->delete();


        DB::table('entreprise')->insert([
            'id_entreprise' => 1,
            'raison_sociale' => 'NEXIS GENERATION TECHNOLOGY',
            'sigle' => 'N*GT',
            'forme_juridique'=> 'SARL',
            'capital' => 10000000,
            'logo_png'=>null,
            'logo_svg'=>null,
            'cachet_png'=>null,
            'signature_png'=>null,
            'quartier' => 'Bastos',
            'ville' =>'Yaoundé',
            'boite_postale' => 'BP 010',
            'email' => 'NGT@gmai.com',
            'niu'=>'M0102600001234X',
            'rccm'=>'RC/YAO/2026/B/123456',
            'validite_devis_jours'=>30,
            'slogan'=>'Technologie et technique au service de vos projets.',
            'signataire_qualite'=>'Gérant NEXIS GENERATION TECHNOLOGY (N*GT)',
            'signataire_nom'=>'Emmanuel Ekoulou',
            'delais'=>'Livraison sous 7 jours ouvrables.',
            'modes_paiement'=>'Espèces,Virement,Chèque,Mobile Money.',
            'penalites_retard'=>'Tout retard de paiement peut entraîner l’application de pénalités de 5 % du montant TTC
impayé, sous réserve des dispositions légales applicables et des stipulations contractuelles.',
        ]);
        // Téléphones de l'entreprise
        DB::table('telephone')->insert([
            ['numero' => '+237 601010101','id_entreprise'=>1],
            ['numero' => '+237 610101010','id_entreprise'=>1],

        ]);
        //Comptes de paiement
        DB::table('compte_paiement')->insert([
            ['type_compte'=>'BANQUE','etablissement'=> 'Afriland First Bank','numero_compte' => '10005-00001-12345678901-23','id_entreprise'=>1],
            ['type_compte'=>'MOBILE_MONEY','etablissement'=>'MTN MoMo','numero_compte'=> '610101010','id_entreprise'=>1],

        ]);
    }
}
