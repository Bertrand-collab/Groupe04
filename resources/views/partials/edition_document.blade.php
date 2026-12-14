<h3>Remise globale</h3>
<form method="POST" action="/documents/{{ $document->id_document }}/remise">
    @csrf
    @method('PUT')

    <select name="remise_type">
        <option value="">Aucune remise</option>
        <option value="POURCENT" @selected(old('remise_type', $document->remise_type) == 'POURCENT')>Pourcentage (%)</option>
        <option value="MONTANT" @selected(old('remise_type', $document->remise_type) == 'MONTANT')>Montant (FCFA)</option>
    </select>

    <input type="number" name="remise_valeur" min="0"
           value="{{ old('remise_valeur', $document->remise_valeur) }}">

    <button type="submit">Enregistrer la remise</button>
</form>

<h2>Ajouter une section</h2>
<form method="POST" action="/documents/{{ $document->id_document }}/sections">
    @csrf
    <input type="text" name="titre" size="40" placeholder="Titre de la section">
    <button type="submit">Ajouter la section</button>
</form>

<h2>Ajouter une ligne</h2>
@if ($sections->isEmpty())
    <p>Créez d'abord une section.</p>
@else
    <form method="POST" action="/documents/{{ $document->id_document }}/lignes">
        @csrf

        <p>
            <label>Section</label><br>
            <select name="id_section">
                @foreach ($sections as $section)
                    <option value="{{ $section->id_section }}"
                        @selected(old('id_section') == $section->id_section)>
                        {{ $section->numero_ordre }}. {{ $section->titre }}
                    </option>
                @endforeach
            </select>
        </p>

        <p>
            <label>Article</label><br>
            <select name="id_article">
                @foreach ($articles as $article)
                    <option value="{{ $article->id_article }}"
                        @selected(old('id_article') == $article->id_article)>
                        {{ $article->reference }} – {{ $article->designation }}
                        ({{ number_format($article->prix_unitaire_ht, 0, ',', ' ') }} FCFA / {{ $article->unite->code_unite }})
                        @if ($article->famille->type_famille === 'MAIN_OEUVRE') [main-d'œuvre] @endif
                    </option>
                @endforeach
            </select>
        </p>

        <p>
            <label>Quantité (fournitures et prestations)</label><br>
            <input type="number" name="quantite" step="0.01" min="0" value="{{ old('quantite') }}">
        </p>

        <p>
            <label>Main-d'œuvre : nombre de jours</label><br>
            <input type="number" name="nb_jours" step="0.5" min="0" value="{{ old('nb_jours') }}">
        </p>

        <p>
            <label>Main-d'œuvre : nombre de personnes</label><br>
            <input type="number" name="nb_personnes" min="1" value="{{ old('nb_personnes') }}">
        </p>

        <button type="submit">Ajouter la ligne</button>
    </form>
@endif