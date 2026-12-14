<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Entreprise extends Model
{
    protected $table = 'entreprise';
    protected $primaryKey = 'id_entreprise';
    public $incrementing = false;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'raison_sociale',
        'sigle',
        'forme_juridique',
        'capital',
        'logo_svg',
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

    protected function casts(): array
    {
        return [
            'capital' => 'integer',
            'validite_devis_jours' => 'integer',
        ];
    }

    public function telephones()
    {
        return $this->hasMany(Telephone::class, 'id_entreprise', 'id_entreprise');
    }

    public function comptes()
    {
        return $this->hasMany(ComptePaiement::class, 'id_entreprise', 'id_entreprise');
    }

    /** L'unique ligne de la table (RG-1). */
    public static function courante(): ?self
    {
        return static::query()->first();
    }

}
