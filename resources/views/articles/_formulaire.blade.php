@csrf
<div class="grille-formulaire">
    <div class="champ-formulaire">
        <label for="reference">Référence</label>
        <input id="reference" type="text" name="reference" maxlength="30" required value="{{ old('reference', $article->reference) }}">
    </div>
    <div class="champ-formulaire">
        <label for="designation">Désignation</label>
        <input id="designation" type="text" name="designation" maxlength="200" required value="{{ old('designation', $article->designation) }}">
    </div>
    <div class="champ-formulaire">
        <label for="prix_unitaire_ht">Prix unitaire HT (FCFA)</label>
        <input id="prix_unitaire_ht" type="number" name="prix_unitaire_ht" min="1" step="1" required value="{{ old('prix_unitaire_ht', $article->prix_unitaire_ht) }}">
    </div>
    <div class="champ-formulaire">
        <label for="id_famille">Famille</label>
        <select id="id_famille" name="id_famille" required>
            <option value="">Choisir une famille</option>
            @foreach ($familles as $famille)
                <option value="{{ $famille->id_famille }}" @selected(old('id_famille', $article->id_famille) == $famille->id_famille)>
                    {{ $famille->categorie->libelle }} — {{ $famille->libelle }}{{ !$famille->est_active ? ' (archivée — article existant)' : '' }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="champ-formulaire">
        <label for="id_unite">Unité</label>
        <select id="id_unite" name="id_unite" required>
            <option value="">Choisir une unité</option>
            @foreach ($unites as $unite)
                <option value="{{ $unite->id_unite }}" @selected(old('id_unite', $article->id_unite) == $unite->id_unite)>{{ $unite->libelle }} ({{ $unite->code_unite }})</option>
            @endforeach
        </select>
    </div>
    <div class="champ-formulaire champ-large">
        <label for="photo">Photo de l’article (facultative)</label>
        @if($article->photo)
            <div class="apercu-photo-formulaire"><img src="{{ asset('storage/'.$article->photo) }}" alt="Photo actuelle de {{ $article->designation }}"></div>
        @endif
        <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp">
        <small>Formats acceptés : JPG, PNG ou WebP. Taille maximale : 3 Mo.</small>
    </div>
    @if ($article->exists)
        <div class="champ-formulaire champ-large">
            <input type="hidden" name="actif" value="0">
            <label class="case-formulaire"><input type="checkbox" name="actif" value="1" @checked(old('actif', $article->actif))> Article actif (proposé dans les nouveaux devis et factures)</label>
        </div>
    @endif
</div>
<div class="barre-actions">
    <button type="submit" class="bouton">Enregistrer</button>
    <a href="/articles" class="bouton-secondaire">Annuler</a>
</div>
