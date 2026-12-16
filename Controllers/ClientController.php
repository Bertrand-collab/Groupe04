<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ClientController extends controller{
    // Liste tous les clients 
    public function index(){
        return Client::all();
    }

    // Affiche un client sur son id
    public function show($id){
        return Client::find0rfail($id);
    }

    //On crée un nouveau client
    public function store(Request $request){
        return Client::create($request->only([
            "Code_client",
            "type_client",
            "nom",
            "niu",
            "telephone",
            "email",
        ]));

        return $client;
    }

    //Supprime un client
    public function destroy($id){
        $client=Client::findOrFail($id);
        $client->delete();
        
        return ["message"=>"Client supprime"];
    }
}