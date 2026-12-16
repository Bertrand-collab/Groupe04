<?php

namespace App\Http\Controllers;

use App\Models\Unite;
use Illuminate\Http\Request;

class UniteController extends Controller
{
    public function index()
    {
        return Unite::all();
    }

    public function show($id)
    {
        return Unite::findOrFail($id);
    }

    public function store(Request $request)
    {
        return Unite::create($request->only([

        ]));
    }

    public function update(Request $request, $id)
    {
        $item = Unite::findOrFail($id);
        $item->update($request->only([

        ]));
        return $item;
    }

    public function destroy($id)
    {
        $item = Unite::findOrFail($id);
        $item->delete();
        return ['message' => 'Unite supprime'];
    }
}
