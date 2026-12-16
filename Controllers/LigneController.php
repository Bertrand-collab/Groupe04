<?php

namespace App\Http\Controllers;

use App\Models\Ligne;
use Illuminate\Http\Request;

class LigneController extends Controller
{
    public function index()
    {
        return Ligne::all();
    }

    public function show($id)
    {
        return Ligne::findOrFail($id);
    }

    public function store(Request $request)
    {
        return Ligne::create($request->only([

        ]));
    }

    public function update(Request $request, $id)
    {
        $item = Ligne::findOrFail($id);
        $item->update($request->only([

        ]));
        return $item;
    }

    public function destroy($id)
    {
        $item = Ligne::findOrFail($id);
        $item->delete();
        return ['message' => 'Ligne supprime'];
    }
}
