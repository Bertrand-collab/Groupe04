<?php

namespace App\Support;

use App\Models\Document;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * EF-18 : empreinte SHA-256 d'un document émis et QR code de vérification.
 *
 * Idée : un document émis est IMMUABLE (RG-15). Son contenu ne change donc jamais,
 * et l'empreinte calculée aujourd'hui sera la même dans un an. Si quelqu'un modifie
 * un montant sur un PDF imprimé, l'empreinte du QR ne correspondra plus à celle que
 * recalcule l'application : la page /verification le révèle.
 *
 * Installation du QR code :  composer require chillerlan/php-qrcode:^5.0
 * (le PNG est dessiné avec l'extension GD, déjà nécessaire à dompdf)
 */
class EmpreinteDocument
{
    /** SHA-256 (64 caractères hexadécimaux) du contenu du document. */
    public static function calculer(Document $document): string
    {
        $totaux = $document->totaux();

        $lignes = DB::select(
            'SELECT s.numero_ordre AS section, l.numero_ordre AS ligne, a.designation,
                    u.code_unite AS unite, l.quantite, m.nb_jours, m.nb_personnes,
                    l.prix_unitaire_applique AS pu, ml.montant_ligne AS montant
               FROM ligne l
               JOIN section s          ON s.id_section = l.id_section
               JOIN article a          ON a.id_article = l.id_article
               JOIN unite u            ON u.id_unite   = a.id_unite
               JOIN v_montant_ligne ml ON ml.id_ligne  = l.id_ligne
          LEFT JOIN ligne_mo m         ON m.id_ligne   = l.id_ligne
              WHERE s.id_document = ?
           ORDER BY s.numero_ordre, l.numero_ordre',
            [$document->id_document]
        );

        // Le tableau est toujours construit dans le même ordre : le texte JSON est donc toujours identique
        $contenu = [
            'numero' => $document->numero,
            'type'   => $document->type_document,
            'date'   => Carbon::parse($document->date_emission)->toDateString(),
            'client' => $document->client->code_client,
            'lignes' => $lignes,
            'totaux' => [
                (string) $totaux->total_brut_ht, (string) $totaux->montant_remise,
                (string) $totaux->net_ht, (string) $totaux->montant_tva, (string) $totaux->total_ttc,
            ],
        ];

        return hash('sha256', json_encode($contenu, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /** Adresse encodée dans le QR code. */
    public static function urlVerification(Document $document): string
    {
        return url('/verification/' . $document->numero) . '?h=' . self::calculer($document);
    }

    /** QR code en PNG, sous forme « data:image/png;base64,… » (directement utilisable dans <img>). */
    public static function qrCode(Document $document): ?string
    {
        // Document brouillon : pas de numéro, donc rien à certifier
        if ($document->numero === null || !class_exists(\chillerlan\QRCode\QRCode::class)) {
            return null;
        }

        $options = new \chillerlan\QRCode\QROptions([
            'outputType'   => \chillerlan\QRCode\Output\QROutputInterface::GDIMAGE_PNG,
            'outputBase64' => true,    // renvoie « data:image/png;base64,… »
            'scale'        => 4,       // taille d'un carré du QR en pixels
            'quietzoneSize' => 1,
        ]);

        return (new \chillerlan\QRCode\QRCode($options))->render(self::urlVerification($document));
    }
}
