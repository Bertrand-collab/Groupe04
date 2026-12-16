<?php

namespace App\Http\Controllers;

use App\Models\Facture;
use Illuminate\Http\Request;

class FactureController extends Controller
{
    public function index()
    {
        return Facture::all();
    }

    public function show($id)
    {
        // $id = id_document
        return Facture::findOrFail($id);
    }

    public function store(Request $request)
    {
        return Facture::create($request->only([
            'id_document',
            'statut_facture',
            'id_devis_origine',
        ]));
    }

    public function update(Request $request, $id)
    {
        $facture = Facture::findOrFail($id);

        $facture->update($request->only([
            'id_document',
            'statut_facture',
            'id_devis_origine',
        ]));

        return $facture;
    }

    public function destroy($id)
    {
        $facture = Facture::findOrFail($id);
        $facture->delete();

        return ['message' => 'Facture supprimee'];
    }
}