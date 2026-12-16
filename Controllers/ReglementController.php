<?php

namespace App\Http\Controllers;

use App\Models\Reglement;
use Illuminate\Http\Request;

class ReglementController extends Controller
{
    public function index()
    {
        return Reglement::all();
    }

    public function show($id)
    {
        return Reglement::findOrFail($id);
    }

    public function store(Request $request)
    {
        return Reglement::create($request->only([

        ]));
    }

    public function update(Request $request, $id)
    {
        $item = Reglement::findOrFail($id);
        $item->update($request->only([

        ]));
        return $item;
    }

    public function destroy($id)
    {
        $item = Reglement::findOrFail($id);
        $item->delete();
        return ['message' => 'Reglement supprime'];
    }
}
