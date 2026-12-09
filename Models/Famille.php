<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Famille extends Model
{
    
    protected $table = 'famille';

    protected $primaryKey = 'id_famille';

    public $timestamps = false;

    protected $fillable = [
        'code_famille',
        'libelle',
        'type_famille',

    ];

    protected function articles(){

      return $this->hasMany(Articles::class,'id_famille','id_famille');
    }
}
