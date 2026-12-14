<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Unite extends Model
{
    protected $table = 'unite';
    protected $primaryKey = 'id_unite';
    public $timestamps = false;

    protected $fillable = [
        'code_unite',
        'libelle',
    ];

    public function articles()
    {
        return $this->hasMany(Article::class, 'id_unite', 'id_unite');
    }

}
