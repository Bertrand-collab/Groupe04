<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Avoir extends Model
{
    protected $table = 'avoir';
    protected $primaryKey = 'id_document';
    public $incrementing = false;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'id_document',
        'motif',
        'id_facture_corrigee',
    ];

    public function document()
    {
        return $this->belongsTo(Document::class, 'id_document', 'id_document');
    }

    public function factureCorrigee()
    {
        return $this->belongsTo(Facture::class, 'id_facture_corrigee', 'id_document');
    }

}
