<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;

class ClientController extends Controller
{
    public function index()
    {
        $clients = Client::orderBy('nom')->get();

        return view('clients.index', ['clients' => $clients]);
    }

    public function creer()
    {
        return View('clients.creer');
    }

    public function enregistrer(Request $request)
    {
        $donnees = $request -> validate([
            'type_client' => 'required|in:PHYSIQUE,MORALE',
            'nom'         => 'required|max:150',
            'niu'         => 'required_if:type_client,MORALE|nullable|max:40',
            'telephone'   => 'nullable|max:20',
            'email'       => 'nullable|email|max:150,'
        ]);

        $client = DB::transaction(function () use ($donnees) {
            $client = Client::create($donnees +['code_client' => 'TMP-' . uniqid()]);

            $client->code_client = ('CLI-' . str_pad($client->id_client, 4, '0', STR_PAD_LEFT));
            $client->save();

            return $client;
        });
        
        return redirect('/clients')->with('succes', 'Client enregistré : ' . $client->code_client);
    }

    public function modifier(Client $client)
    {
        return view('clients.modifier', ['client' => $client]);
    }

    public function mettreAjour(Request $request, Client $client)
    {
        $donnees = $request -> validate([
            'type_client' => 'required|in:PHYSIQUE,MORALE',
            'nom'         => 'required|max:150',
            'niu'         => 'required_if:type_client,MORALE|nullable|max:40',
            'telephone'   => 'nullable|max:20',
            'email'       => 'nullable|email|max:150,'
        ]);

        $client->update($donnees);

        return redirect('/clients')->with('succes', 'Client modifié : ' . $client->code_client);
    }

    public function supprimer(Client $client)
    {
        try {
            $client->delete();
        } catch (QueryException $e) {
            return redirect('/clients')->with('erreur', 'Suppression impossible : ce client a des adresses ou des documents.');
        }

        return redirect('/clients')->with('succes', 'Client supprimé.');
    }

    public function voir(Client $client)
    {
        return view('clients.voir', ['client' => $client]);
    }
}
