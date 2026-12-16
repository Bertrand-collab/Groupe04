<?php
namespace App\Http\Controllers;
use App\Models\Devis;
use Illuminate\Http\Request;

class DevisController extends Controller{
    public function index(){
        return Devis::all();
    } 
    public function show($id){
        // $id = id_document
        return Devis::findOrFail($id);
    }
    public function store(Request $request){
        return Devis::create($request->only([
        'id_document',
        'duree_validite_jours',
        'statut_devis',
    ]));
}
     

    public function update(Request $request, $id){
        $devis = Devis::finOrFail($id);
        $devis->update($request->only([
              'id_document',
              'duree_validite_jours',
              'statut_devis',
        ]));

        return $devis;
    }

    public function destroy($id){
        $devis = Devis::findOrFail($id);
        $devis->delete();

        return ["message"=>'Devis supprime'];
    }
}