<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    protected $table = 'section';

    protected $primaryKey = 'id_section';

    public $timestamps = false;

    protected $fillable = [
        'numero_ordre',
        'titre',
        'id_document',
    ];

    public function document()
    {
        return $this->belongsTo(Document::class, 'id_document', 'id_document');
    }

    public function lignes()
    {
        return $this->hasMany(Ligne::class, 'id_section', 'id_section');
    }
}
