<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TauxTva extends Model
{
    
    protected $table = 'taux_tva';

    protected $primaryKey = 'id_taux';

    public $timestamps = false;

    protected $fillable = [
        'taux',
        'date_effet' => 'date',
       

    ];

}
