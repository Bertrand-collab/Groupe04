@extends('layouts.gestion')

@section('titre', 'Journal d\'audit')

@section('contenu')
<h1>Journal d'audit</h1>

<form method="GET" action="/journal">
    Du <input type="date" name="du" value="{{ $filtres['du'] ?? '' }}">
    au <input type="date" name="au" value="{{ $filtres['au'] ?? '' }}">

    <select name="action">
        <option value="">Toutes les actions</option>
        @foreach (['CREATION', 'EMISSION', 'ANNULATION', 'SUPPRESSION'] as $a)
            <option value="{{ $a }}" @selected(($filtres['action'] ?? '') === $a)>{{ $a }}</option>
        @endforeach
    </select>

    <select name="type_objet">
        <option value="">Tous les objets</option>
        @foreach (['DEVIS', 'FACTURE', 'AVOIR', 'REGLEMENT', 'CLIENT'] as $t)
            <option value="{{ $t }}" @selected(($filtres['type_objet'] ?? '') === $t)>{{ $t }}</option>
        @endforeach
    </select>

    <select name="id_utilisateur">
        <option value="">Tous les utilisateurs</option>
        @foreach ($utilisateurs as $u)
            <option value="{{ $u->id_utilisateur }}" @selected((string) ($filtres['id_utilisateur'] ?? '') === (string) $u->id_utilisateur)>{{ $u->login }}</option>
        @endforeach
    </select>

    <button type="submit">Filtrer</button>
    <a href="/journal">Réinitialiser</a>
</form>

<div class="table-defilante"><table>
    <tr><th>Date et heure</th><th>Utilisateur</th><th>Action</th><th>Objet</th></tr>
    @forelse ($lignes as $l)
        @php($lien = \App\Http\Controllers\JournalController::lien($l->type_objet, $l->id_objet))
        <tr>
            <td>{{ \Carbon\Carbon::parse($l->date_heure)->format('d/m/Y H:i:s') }}</td>
            <td>{{ $l->nom_complet }} ({{ $l->login }})</td>
            <td>{{ $l->action }}</td>
            <td>
                @if ($lien)
                    <a href="{{ $lien }}">{{ $l->type_objet }} n° {{ $l->id_objet }}</a>
                @else
                    {{ $l->type_objet }} n° {{ $l->id_objet }}
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="4">Aucune trace pour ces critères.</td></tr>
    @endforelse
</table></div>

{{ $lignes->links('partials.pagination') }}
@endsection
