<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    protected $table = 'article';
    protected $primaryKey = 'id_article';
    public $timestamps = false;

    protected $fillable = [
        'reference', 'designation', 'prix_unitaire_ht', 'actif',
        'id_famille', 'id_unite', 'photo',
    ];

    protected function casts(): array
    {
        return ['prix_unitaire_ht' => 'integer', 'actif' => 'boolean'];
    }

    public function famille()
    {
        return $this->belongsTo(Famille::class, 'id_famille', 'id_famille');
    }

    public function unite()
    {
        return $this->belongsTo(Unite::class, 'id_unite', 'id_unite');
    }

    public function lignes()
    {
        return $this->hasMany(Ligne::class, 'id_article', 'id_article');
    }
}
