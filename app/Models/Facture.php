<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Facture extends Model
{
    protected $table = 'facture';
    protected $primaryKey = 'id_document';
    public $incrementing = false;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'id_document',
        'id_devis_origine',
    ];

    public function document()
    {
        return $this->belongsTo(Document::class, 'id_document', 'id_document');
    }

    public function devisOrigine()
    {
        return $this->belongsTo(Devis::class, 'id_devis_origine', 'id_document');
    }

    public function reglements()
    {
        return $this->hasMany(Reglement::class, 'id_facture', 'id_document');
    }

    public function avoirs()
    {
        return $this->hasMany(Avoir::class, 'id_facture_corrigee', 'id_document');
    }

    /** Total TTC, total réglé et solde restant, lus dans la vue v_solde_facture (RG-18). */
    public function solde(): ?object
    {
        return DB::selectOne(
            'SELECT * FROM v_solde_facture WHERE id_document = ?',
            [$this->id_document]
        );
    }

}
