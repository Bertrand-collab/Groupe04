<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index()
    {
        return User::all();
    }

    public function show($id)
    {
        return User::findOrFail($id);
    }

    public function store(Request $request)
    {
        return User::create($request->only([

        ]));
    }

    public function update(Request $request, $id)
    {
        $item = User::findOrFail($id);
        $item->update($request->only([

        ]));
        return $item;
    }

    public function destroy($id)
    {
        $item = User::findOrFail($id);
        $item->delete();
        return ['message' => 'User supprime'];
    }
}
