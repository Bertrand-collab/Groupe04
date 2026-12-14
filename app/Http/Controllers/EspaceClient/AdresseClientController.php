<?php

namespace App\Http\Controllers\EspaceClient;

use App\Http\Controllers\Controller;
use App\Models\Adresse;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Le client gère ses propres adresses (facturation, livraison). */
class AdresseClientController extends Controller
{
    public function index()
    {
        return view('espace-client.adresses', [
            'adresses' => Auth::guard('client')->user()->client->adresses()->orderBy('type_adresse')->get(),
        ]);
    }

    public function enregistrer(Request $request)
    {
        $donnees = $request->validate([
            'type_adresse' => 'required|in:FACTURATION,CHANTIER_LIVRAISON',
            'quartier'     => 'required|max:100',
            'ville'        => 'required|max:100',
            'complement'   => 'nullable|max:150',
        ]);

        Auth::guard('client')->user()->client->adresses()->create($donnees);

        return redirect('/espace-client/adresses')->with('succes', 'Adresse ajoutée.');
    }

    public function supprimer(Adresse $adresse)
    {
        abort_unless((int) $adresse->id_client === (int) Auth::guard('client')->id(), 404);

        try {
            $adresse->delete();
        } catch (QueryException $e) {
            return back()->with('erreur', 'Suppression impossible : cette adresse est utilisée par un document.');
        }

        return redirect('/espace-client/adresses')->with('succes', 'Adresse supprimée.');
    }
}
