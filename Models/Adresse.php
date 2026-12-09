<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Adresse extends Model
{
   
    protected $table = 'adresse';

    protected $primaryKey = 'id_adresse';

    public $timestamps = false;

    protected $fillable = [
        'id_client',
        'type_adresse',
        'quartier',
        'ville',
        'complement',
    ];

    protected function client()
    {
        return $this->belongsTo(Client::class,'id_client','id_client');
    }

}
