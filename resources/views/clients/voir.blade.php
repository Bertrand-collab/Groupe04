@extends('layouts.gestion')

@section('titre', $client->nom)

@section('contenu')
<h1>{{ $client->nom }}</h1>
<p><a href="/clients" class="lien-retour">← Liste des clients</a></p>

<p>
    Code : {{ $client->code_client }}<br>
    Type : {{ $client->type_client }}<br>
    NIU : {{ $client->niu }}<br>
    Téléphone : {{ $client->telephone }}<br>
    Email : {{ $client->email }}
</p>

<h2>Adresses</h2>

<div class="table-defilante"><table>
    <thead>
        <tr>
            <th>Type</th>
            <th>Quartier</th>
            <th>Ville</th>
            <th>Complément</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($client->adresses as $adresse)
            <tr>
                <td>{{ $adresse->type_adresse === 'FACTURATION' ? 'Facturation' : 'Chantier / livraison' }}</td>
                <td>{{ $adresse->quartier }}</td>
                <td>{{ $adresse->ville }}</td>
                <td>{{ $adresse->complement }}</td>
                <td>
                    @if (in_array(auth()->user()->role, ['COMMERCIAL', 'ADMINISTRATEUR']))
                        <form method="POST" action="/adresses/{{ $adresse->id_adresse }}" class="en-ligne" onsubmit="return confirm('Supprimer cette adresse ?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="bouton-danger">Supprimer</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">Aucune adresse enregistrée.</td>
            </tr>
        @endforelse
    </tbody>
</table></div>

@if (in_array(auth()->user()->role, ['COMMERCIAL', 'ADMINISTRATEUR']))
    <h3>Ajouter une adresse</h3>

    <form method="POST" action="/clients/{{ $client->id_client }}/adresses">
        @csrf

        <p>
            <label>Type</label><br>
            <select name="type_adresse">
                <option value="FACTURATION" @selected(old('type_adresse') == 'FACTURATION')>Facturation</option>
                <option value="CHANTIER_LIVRAISON" @selected(old('type_adresse') == 'CHANTIER_LIVRAISON')>Chantier / livraison</option>
            </select>
        </p>

        <p>
            <label>Quartier</label><br>
            <input type="text" name="quartier" value="{{ old('quartier') }}">
        </p>

        <p>
            <label>Ville</label><br>
            <input type="text" name="ville" value="{{ old('ville') }}">
        </p>

        <p>
            <label>Complément (facultatif)</label><br>
            <input type="text" name="complement" value="{{ old('complement') }}">
        </p>

        <button type="submit">Ajouter l'adresse</button>
    </form>
@endif

@if (in_array(auth()->user()->role, ['COMMERCIAL', 'ADMINISTRATEUR']))
    <p class="barre-actions"><a href="/clients/{{ $client->id_client }}/devis/creer" class="bouton">+ Créer un devis pour ce client</a></p>
@endif
@if (in_array(auth()->user()->role, ['COMMERCIAL', 'ADMINISTRATEUR']))
    <p class="barre-actions"><a href="/clients/{{ $client->id_client }}/factures/creer" class="bouton">+ Créer une facture (sans devis)</a></p>
@endif
@endsection
