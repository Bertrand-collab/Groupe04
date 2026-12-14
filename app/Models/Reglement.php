<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reglement extends Model
{
    protected $table = 'reglement';
    protected $primaryKey = 'id_reglement';
    public $timestamps = false;

    protected $fillable = [
        'date_reglement',
        'montant',
        'mode_reglement',
        'reference',
        'id_facture',
    ];

    protected function casts(): array
    {
        return [
            'date_reglement' => 'date:Y-m-d',
            'montant' => 'integer',
        ];
    }

    public function facture()
    {
        return $this->belongsTo(Facture::class, 'id_facture', 'id_document');
    }

}
