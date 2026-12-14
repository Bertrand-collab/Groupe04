@extends('layouts.gestion')

@section('titre', 'Client')

@section('contenu')
<h1>Clients</h1>

<p class="barre-actions"><a href="/clients/creer" class="bouton">+ Nouveau client</a></p>
<div class="table-defilante"><table>
    <thead>
        <tr>
            <th>Code</th>
            <th>Type</th>
            <th>Nom</th>
            <th>NIU</th>
            <th>Téléphone</th>
            <th>Email</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($clients as $client)
        <tr>
            <td><a href="/clients/{{ $client->id_client }}">{{ $client->code_client }}</a></td>
            <td>{{ $client->type_client}}</td>
            <td>{{ $client->nom }}</td>
            <td>{{ $client->niu }}</td>
            <td>{{ $client->telephone }}</td>
            <td>{{$client->email }}</td>
            <td>
                <a href="/clients/{{ $client->id_client }}/modifier">Modifier</a>

                @if (auth()->user()->role === 'ADMINISTRATEUR')
                    <form method="POST" action="/clients/{{ $client->id_client }}" class="en-ligne" onsubmit="return confirm('Supprimer ce client ?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="bouton-danger">Supprimer</button>
                    </form>
                @endif
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="7">Aucun client enregistré.</td>
        </tr>
        @endforelse
    </tbody>
</table></div>
@endsection
