<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    
    protected $table = 'document';

    protected $primaryKey = 'id_document';

    public $timestamps = false;

    protected $fillable = [
        'type_document',
        'numero',
        'date_creation',
        'date_emission',
        'remise_type',
        'remise_valeur',
        'motif_exoneration',
        'id_client',
        'id_adresse_facturation',
        'id_adresse_execution',
        'id_taux',

    ];

    protected function casts(): array
    {
        return [
            'date_creation' => 'date',
            'date_emission' => 'date',
            'remise_valeur' => 'decimal:0',
        ];
    }

    public function adresseFacturation(){
        return $this->belongsTo(Adresse::class,'id_adresse_facturation','id_adresse');
    }

    public function adresseExecution(){
        return $this->belongsTo(Adresse::class,'id_adresse_execution',id_adresse);
    }

    public function tauxTva(){
        return $this->belongsTo(TauxTva::class,'id_taux','id_taux');
    }

    public function devis(){
        return $this->hasOne(Devis::class,'id_document',id_document);
    }

    public function facture(){
        return $this->hasOne(Facture::class,'id_document',id_document);
    }

     public function avoir(){
        return $this->hasOne(Avoir::class,'id_document',id_document);
    }
}
