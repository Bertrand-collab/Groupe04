<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Telephone extends Model
{
   
    protected $table = 'telephone';

    protected $primaryKey = 'id_telephone';

    public $timestamps = false;

    protected $fillable = [
        'id_entreprise',
        'numero',
    ];

    protected function entreprise() 
    {
        return $this->belongsTo(Entreprise::class,'id_entreprise','id_entreprise');
    }

}
