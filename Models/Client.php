<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    protected $table = 'client';
    protected $primaryKey = 'id_client';
    public $timestamps = false;
    protected $fillable = [
        'code_client',
        'type_client',
        'nom',
        'niu',
        'telephone',
        'email',
    ];
}
