<?php

namespace App\Http\Controllers;

use App\Models\Adresse;
use App\Models\Client;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class AdresseController extends Controller
{
    public function enregistrer(Request $request, Client $client)
    {
        $donnees = $request -> validate([
            'type_adresse'  => 'required|in:FACTURATION,CHANTIER_LIVRAISON',
            'quartier'      => 'required|max:100',
            'ville'         => 'required|max:100',
            'complement'    => 'nullable|max:150',
        ]);

        $client->adresses()->create($donnees);

        return redirect('/clients/' . $client->id_client)->with('succes', 'Adresse ajoutée.');
    }

    public function supprimer(Adresse $adresse)
    {
        $idClient = $adresse->id_client;

        try {
            $adresse->delete();
        } catch (QueryException $e) {
            return redirect('/clients/' . $idClient)->with('erreur', 'Suppression impossible : cette adresse est utilisée par un document.');
        }

        return redirect('/clients/' . $idClient)->with('succes', 'Adresse supprimée.');
    }
}
