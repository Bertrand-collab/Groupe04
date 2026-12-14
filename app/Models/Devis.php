<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Devis extends Model
{
    protected $table = 'devis';
    protected $primaryKey = 'id_document';
    public $incrementing = false;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'id_document',
        'duree_validite_jours',
        'statut_devis',
    ];

    protected function casts(): array
    {
        return [
            'duree_validite_jours' => 'integer',
        ];
    }

    public function document()
    {
        return $this->belongsTo(Document::class, 'id_document', 'id_document');
    }

    public function factures()
    {
        return $this->hasMany(Facture::class, 'id_devis_origine', 'id_document');
    }

}
