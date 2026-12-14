<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Document extends Model
{
    protected $table = 'document';
    protected $primaryKey = 'id_document';
    public $timestamps = false;

    protected $fillable = [
        'type_document',
        'date_creation',
        'remise_type',
        'remise_valeur',
        'motif_exoneration',
        'id_client',
        'id_adresse_facturation',
        'id_adresse_execution',
        'id_taux',
    ];

    protected function casts(): array
    {
        return [
            'date_creation' => 'date:Y-m-d',
            'date_emission' => 'date:Y-m-d',
            'remise_valeur' => 'integer',
        ];
    }

    public function client()
    {
        return $this->belongsTo(Client::class, 'id_client', 'id_client');
    }

    public function adresseFacturation()
    {
        return $this->belongsTo(Adresse::class, 'id_adresse_facturation', 'id_adresse');
    }

    public function adresseExecution()
    {
        return $this->belongsTo(Adresse::class, 'id_adresse_execution', 'id_adresse');
    }

    public function tauxTva()
    {
        return $this->belongsTo(TauxTva::class, 'id_taux', 'id_taux');
    }

    public function sections()
    {
        return $this->hasMany(Section::class, 'id_document', 'id_document');
    }

    public function devis()
    {
        return $this->hasOne(Devis::class, 'id_document', 'id_document');
    }

    public function facture()
    {
        return $this->hasOne(Facture::class, 'id_document', 'id_document');
    }

    public function avoir()
    {
        return $this->hasOne(Avoir::class, 'id_document', 'id_document');
    }

    /**
     * Totaux lus dans la vue v_totaux_document : aucun total n'est recalculé en PHP.
     * Colonnes : total_brut_ht, montant_remise, net_ht, montant_tva, total_ttc.
     */
    public function totaux(): ?object
    {
        return DB::selectOne(
            'SELECT * FROM v_totaux_document WHERE id_document = ?',
            [$this->id_document]
        );
    }

    /**
     * Émission : numéro, date d'émission et statut sont gérés par la procédure SQL (RG-14, RG-15).
     * Les triggers refusent l'opération avec un message clair (QueryException) si une règle est violée.
     */
    public function emettre(): void
    {
        DB::transaction(function () {
            DB::statement('CALL emettre_document(?)', [$this->id_document]);
        });
        $this->refresh();
    }

    public function estEmis(): bool
    {
        return $this->numero !== null;
    }

}
