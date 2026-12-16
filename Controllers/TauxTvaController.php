<?php

namespace App\Http\Controllers;

use App\Models\TauxTva;
use Illuminate\Http\Request;

class TauxTvaController extends Controller
{
    public function index()
    {
        return TauxTva::all();
    }

    public function show($id)
    {
        return TauxTva::findOrFail($id);
    }

    public function store(Request $request)
    {
        return TauxTva::create($request->only([

        ]));
    }

    public function update(Request $request, $id)
    {
        $item = TauxTva::findOrFail($id);
        $item->update($request->only([

        ]));
        return $item;
    }

    public function destroy($id)
    {
        $item = TauxTva::findOrFail($id);
        $item->delete();
        return ['message' => 'TauxTva supprime'];
    }
}
