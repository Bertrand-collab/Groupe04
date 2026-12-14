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

    public function adresses()
    {
        return $this->hasMany(Adresse::class, 'id_client', 'id_client');
    }

    public function documents()
    {
        return $this->hasMany(Document::class, 'id_client', 'id_client');
    }

}
