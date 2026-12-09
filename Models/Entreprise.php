<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Entreprise extends Model
{
    protected $table = 'entreprise';
    
    protected $primaryKey = 'id_entreprise';

    public $timestamps = false;
     
    protected $fillable = [
        'id_entreprise',
        'raison_sociale',
        'sigle',
        'forme_juridique',
        'capital',
        'logo_png',
        'cachet_png',
        'signature_png',
        'signataire_nom',
        'signataire_qualite',
        'slogan',
        'quartier',
        'ville',
        'boite_postale',
        'email',
        'site_web',
        'niu',
        'rccm',
        'validite_devis_jours',
        'delais',
        'modes_paiement',
        'penalites_retard',
    ];

    protected function casts():array
    {
        return  [
        'capital' => 'decimal:0',
        'validite_devis_jours' => 'integer',
       ];
    }  
}
