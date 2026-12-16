<?php

namespace App\Http\Controllers;

use App\Models\Avoir;
use Illuminate\Http\Request;

class avoirController extends controller{
    public function index(){
        return Avoir::all();
    }
    public function show($id){
        // $id = id_document, car la cle de Avoir est id_document
        return Avoir::findOrFail($id);
    }
    public  function store(Request $request){
        return Avoir::create($request->only([
            "id_document",
            "motif",
            "id_facture_corrigee",

        ]));
    }
    public function update(Request $request,$id){
        $avoir= Avoir::findOrFail($id);
        $avoir->update($request->only([
            'id_document',
            'motif',
            'id_facture_corigee',

        ]));
         
        return $avoir;
    }

    public function destroy($id){
        $avoir = Avoir:: findOrFail($id);
        $avoir->delete();
        return ["message"=>"Avoir Supprime"];
    }
}