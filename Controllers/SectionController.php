<?php

namespace App\Http\Controllers;

use App\Models\Section;
use Illuminate\Http\Request;

class SectionController extends Controller
{
    public function index()
    {
        return Section::all();
    }

    public function show($id)
    {
        return Section::findOrFail($id);
    }

    public function store(Request $request)
    {
        return Section::create($request->only([

        ]));
    }

    public function update(Request $request, $id)
    {
        $item = Section::findOrFail($id);
        $item->update($request->only([

        ]));
        return $item;
    }

    public function destroy($id)
    {
        $item = Section::findOrFail($id);
        $item->delete();
        return ['message' => 'Section supprime'];
    }
}
