<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    public function index()
    {
        return Document::all();
    }

    public function show($id)
    {
        return Document::findOrFail($id);
    }

    public function store(Request $request)
    {
        return Document::create($request->only([
            'type_document',
            'numero',
            'date_creation',
            'date_emission',
            'remise_type',
            'remise_valeur',
            'motif_exoneration',
            'id_client',
            'id_adresse_facturation',
            'id_adresse_execution',
            'id_taux',
        ]));
    }

    public function update(Request $request, $id)
    {
        $document = Document::findOrFail($id);

        $document->update($request->only([
            'type_document',
            'numero',
            'date_creation',
            'date_emission',
            'remise_type',
            'remise_valeur',
            'motif_exoneration',
            'id_client',
            'id_adresse_facturation',
            'id_adresse_execution',
            'id_taux',
        ]));

        return $document;
    }

    public function destroy($id)
    {
        $document = Document::findOrFail($id);
        $document->delete();

        return ['message' => 'Document supprime'];
    }
}