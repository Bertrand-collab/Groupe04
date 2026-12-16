<?php

namespace App\Http\Controllers;

use App\Models\ComptePaiement;
use Illuminate\Http\Request;

class ComptepaiementController extends Controller{
    public function index(){
        return ComptePaiement::all();
    }
    public function show($id){
        return  ComptePaiement::findOrfail($id);
    }
    public function store(Request $request){
        return ComptePaiement::create($request->only([
             'id_entreprise',
             'type_compte',
             'etablisement',
             'numero_compte',
        ]));

        return $compte;
    }

    public function destroy($id){
        $compte = ComptePaiement::findorfail($id);
        $compte->delete();

        return ["message"=>"Compte de paiement supprime"];
    }
}