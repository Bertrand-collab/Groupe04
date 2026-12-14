@extends('layouts.gestion')

@section('titre', 'Familles du catalogue')

@section('contenu')
<div class="titre-section">
    <div>
        <h1>Familles du catalogue</h1>
        <p class="texte-secondaire">Classez les articles dans les catégories fixes de NST SARL.</p>
    </div>
    <a href="/familles/creer" class="bouton">+ Nouvelle famille</a>
</div>

<div class="carte">
    <p><strong>Catégories disponibles :</strong> Fournitures, Prestations et Services. Elles sont fixes ; seules les familles sont administrables.</p>
    <div class="table-defilante">
        <table>
            <thead><tr><th>Code</th><th>Famille</th><th>Catégorie</th><th>Type métier</th><th>Articles</th><th>État</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($familles as $famille)
                <tr>
                    <td>{{ $famille->code_famille }}</td>
                    <td>{{ $famille->libelle }}</td>
                    <td>{{ $famille->categorie->libelle }}</td>
                    <td>{{ ['FOURNITURE' => 'Fourniture', 'PRESTATION' => 'Prestation', 'MAIN_OEUVRE' => 'Main-d’œuvre'][$famille->type_famille] ?? $famille->type_famille }}</td>
                    <td>{{ $famille->articles_count }}</td>
                    <td><span class="pastille {{ $famille->est_active ? 'statut-accepte' : 'statut-refuse' }}">{{ $famille->est_active ? 'Active' : 'Archivée' }}</span></td>
                    <td class="actions-tableau">
                        <a href="/familles/{{ $famille->id_famille }}/modifier">Modifier</a>
                        @if($famille->est_active)
                            <form method="POST" action="/familles/{{ $famille->id_famille }}/desactiver" onsubmit="return confirm('Archiver cette famille ? Les articles et documents existants seront conservés.');">
                                @csrf
                                <button class="lien-danger" type="submit">Archiver</button>
                            </form>
                        @else
                            <form method="POST" action="/familles/{{ $famille->id_famille }}/reactiver">
                                @csrf
                                <button class="lien-action" type="submit">Réactiver</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="vide">Aucune famille enregistrée.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
