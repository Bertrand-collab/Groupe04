<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Support\EmpreinteDocument;
use Illuminate\Http\Request;

/**
 * Page publique (sans connexion) ouverte en scannant le QR code d'un PDF.
 * Elle recalcule l'empreinte et la compare à celle du QR. Elle n'affiche que
 * des informations non personnelles : numéro, type, date, montant TTC.
 */
class VerificationController extends Controller
{
    public function verifier(Request $request, string $numero)
    {
        $document = Document::where('numero', $numero)->first();
        $fournie  = (string) $request->query('h', '');

        $authentique = false;
        if ($document !== null && $fournie !== '') {
            // hash_equals compare en temps constant (bonne pratique pour comparer des empreintes)
            $authentique = hash_equals(EmpreinteDocument::calculer($document), $fournie);
        }

        return view('verification', [
            'authentique' => $authentique,
            'numero'      => $numero,
            'document'    => $authentique ? $document : null,
            'totaux'      => $authentique ? $document->totaux() : null,
        ]);
    }
}
