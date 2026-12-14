@extends('layouts.gestion')

@section('titre', 'Nouveau devis')

@section('contenu')
<h1>Nouveau devis pour {{ $client->nom }}</h1>
<p><a href="/clients/{{ $client->id_client }}" class="lien-retour">← Fiche client</a></p>

<form method="POST" action="/clients/{{ $client->id_client }}/devis">
    @csrf

    <p>
        <label>Adresse de facturation</label><br>
        <select name="id_adresse_facturation">
            @foreach ($adressesFacturation as $adresse)
                <option value="{{ $adresse->id_adresse }}"
                    @selected(old('id_adresse_facturation') == $adresse->id_adresse)>
                    {{ $adresse->quartier }}, {{ $adresse->ville }}
                </option>
            @endforeach
        </select>
    </p>

    <p>
        <label>Lieu d'exécution (facultatif)</label><br>
        <select name="id_adresse_execution">
            <option value="">— Aucun —</option>
            @foreach ($adressesExecution as $adresse)
                <option value="{{ $adresse->id_adresse }}"
                    @selected(old('id_adresse_execution') == $adresse->id_adresse)>
                    {{ $adresse->quartier }}, {{ $adresse->ville }}
                </option>
            @endforeach
        </select>
    </p>

    <p>
        <label>Durée de validité (jours)</label><br>
        <input type="number" name="duree_validite_jours" min="1" max="365"
               value="{{ old('duree_validite_jours', 30) }}">
    </p>

    <p>
        <label>TVA</label><br>
        <label>
            <input type="radio" name="tva" value="APPLICABLE"
                   @checked(old('tva', 'APPLICABLE') == 'APPLICABLE')>
            Applicable
            @if ($taux) ({{ $taux->taux }} %) @endif
        </label><br>
        <label>
            <input type="radio" name="tva" value="EXONERE" @checked(old('tva') == 'EXONERE')>
            Exonéré
        </label>
    </p>

    <p>
        <label>Motif d'exonération (obligatoire si exonéré)</label><br>
        <input type="text" name="motif_exoneration" size="50" value="{{ old('motif_exoneration') }}">
    </p>

    <button type="submit">Créer le brouillon</button>
    <a href="/clients/{{ $client->id_client }}">Annuler</a>
</form>
@endsection
