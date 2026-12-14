<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ligne extends Model
{
    protected $table = 'ligne';
    protected $primaryKey = 'id_ligne';
    public $timestamps = false;

    protected $fillable = [
        'numero_ordre',
        'quantite',
        'prix_unitaire_applique',
        'id_section',
        'id_article',
    ];

    protected function casts(): array
    {
        return [
            'numero_ordre' => 'integer',
            'quantite' => 'decimal:2',
            'prix_unitaire_applique' => 'integer',
        ];
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'id_section', 'id_section');
    }

    public function article()
    {
        return $this->belongsTo(Article::class, 'id_article', 'id_article');
    }

    public function detailMo()
    {
        return $this->hasOne(LigneMo::class, 'id_ligne', 'id_ligne');
    }

}
