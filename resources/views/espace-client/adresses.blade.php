@extends('layouts.client')
@section('titre', 'Mes adresses')

@section('contenu')
    <h1>Mes adresses</h1>
    @include('partials.erreurs')

    <table class="tableau">
        @foreach ($adresses as $a)
            <tr>
                <td>{{ $a->type_adresse === 'FACTURATION' ? 'Facturation' : 'Livraison / chantier' }}</td>
                <td>{{ $a->quartier }}, {{ $a->ville }}{{ $a->complement ? ' – ' . $a->complement : '' }}</td>
                <td>
                    <form method="POST" action="/espace-client/adresses/{{ $a->id_adresse }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="lien">Supprimer</button>
                    </form>
                </td>
            </tr>
        @endforeach
    </table>

    <h2>Ajouter une adresse</h2>
    <form method="POST" action="/espace-client/adresses" class="formulaire">
        @csrf
        <label>Type
            <select name="type_adresse">
                <option value="CHANTIER_LIVRAISON">Livraison / chantier</option>
                <option value="FACTURATION">Facturation</option>
            </select>
        </label>
        <label>Quartier <input type="text" name="quartier" value="{{ old('quartier') }}" required></label>
        <label>Ville <input type="text" name="ville" value="{{ old('ville') }}" required></label>
        <label>Complément <input type="text" name="complement" value="{{ old('complement') }}"></label>
        <button type="submit" class="bouton">Ajouter</button>
    </form>
@endsection
