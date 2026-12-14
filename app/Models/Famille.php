<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Famille extends Model
{
    protected $table = 'famille';
    protected $primaryKey = 'id_famille';
    public $timestamps = false;

    protected $fillable = [
        'code_famille', 'libelle', 'type_famille', 'id_categorie', 'est_active',
    ];

    protected function casts(): array
    {
        return ['est_active' => 'boolean'];
    }

    public function categorie()
    {
        return $this->belongsTo(Categorie::class, 'id_categorie', 'id_categorie');
    }

    public function articles()
    {
        return $this->hasMany(Article::class, 'id_famille', 'id_famille');
    }

    /** Conservé : les triggers SQL s'appuient sur ce type métier. */
    public function estMainOeuvre(): bool
    {
        return $this->type_famille === 'MAIN_OEUVRE';
    }
}
