<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Facture extends Model
{
    protected $table = 'facture';

    protected $primaryKey = 'id_document';

    public $timestamps = false;

    protected $fillable = [
        'id_document',
        'statut_facture',
        'id_devis_origine',
    ];


     public function document(){
        return $this->belongsTo(Document::class,'id_document','id_document');
    }

    public function devisOrigine()
    {
        return $this->belongsTo(Devis::class,'id_document','id_document');
    }
   
}
