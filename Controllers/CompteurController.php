<?php

namespace App\Http\Controllers;

use App\Models\Compteur;
use illuminate\Http\Request;

class CompteurController extends Controller{
    public function index(){
        return Compteur::all();
    }

    public function show($type_document,$annee){
        //Compteur n'a pas de cle primaire, on cherche avec + annee
        return Compteur::where('type_document',$type_document)
        ->where("annee",$annee)
        ->firstOrFail();
    }

    public function store(Request $request){
        return Compteur::create($request->only([
              'type_document',
              'annee',
              'dernier_numero',
        ]));
    }
    public function uptade(Request $request, $type_document,$annee){
        $compteur= Compteur::where('type_document',$type_document)
        ->where('annee',$annee)
        ->firstOrFail();
        
        $compteur->delete();

        return ["message"=>"Compteur supprime"];
    }
}