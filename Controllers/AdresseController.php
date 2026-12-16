<?php

namespace App\Http\Controllers;

use App\Models\Adresse;
use Illuminate\Http\Request;

class AdresseController extends contoller{
    public function index(){
        return Adresse::all();
    }

    public function show($id){
        return Adresse::findOrFail($id);
    }
    public function store(Request $request){
        return adresse::create($request->only([
            "id_client",
            "type_client",
            "quartier",
            "ville",
            "complement",
        ]));
        return $adresse;
    }
    public function destroy($id){
        $adresse = Adresse::findOrFail($id);
        $adresse->delete();

        return ["message"=>"Adresse supprimee"];
    }
}