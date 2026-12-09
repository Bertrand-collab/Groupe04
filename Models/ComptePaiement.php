<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComptePaiement extends Model
{
 
    protected $table = 'compte_paiement';

    protected $primaryKey = 'id_compte';

    public $timestamps = false;

    protected $fillable = [
        'id_entreprise',
        'type_compte',
        'etablissement',
        'numero_compte',
    ];

    protected function entreprise()
    {
        return $this->belongsTo(Entreprise::class,'id_entreprise','id_entreprise');
    }

}
