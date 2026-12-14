<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Categorie extends Model
{
    protected $table = 'categorie';
    protected $primaryKey = 'id_categorie';
    public $timestamps = false;

    protected $fillable = ['code_categorie', 'libelle'];

    public function familles()
    {
        return $this->hasMany(Famille::class, 'id_categorie', 'id_categorie');
    }
}
