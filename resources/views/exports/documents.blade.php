@extends('layouts.gestion')

@section('titre', 'Export CSV')

@section('contenu')
<h1>Export des documents émis (CSV)</h1>

<div class="carte">
<form method="GET" action="/exports/documents/telecharger">
    Du <input type="date" name="du" value="{{ old('du', $du) }}" required>
    au <input type="date" name="au" value="{{ old('au', $au) }}" required>
    <button type="submit">Télécharger le CSV</button>
</form>
</div>

<p>Le fichier contient les devis, factures et avoirs émis sur la période. Les avoirs sont en négatif.
   Ouvrez-le avec Excel : accents et séparateur « ; » sont prévus.</p>
@endsection
