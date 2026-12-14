@extends('layouts.gestion')

@section('titre', 'Entreprise')

@section('contenu')
<h1>Paramètres de l'entreprise émettrice</h1>

<form method="POST" action="/entreprise" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <h2>Identité</h2>
    <p>
        <label>Raison sociale</label><br>
        <input type="text" name="raison_sociale" size="50" value="{{ old('raison_sociale', $entreprise->raison_sociale) }}">
    </p>
    <p>
        <label>Sigle</label><br>
        <input type="text" name="sigle" value="{{ old('sigle', $entreprise->sigle) }}">
    </p>
    <p>
        <label>Forme juridique</label><br>
        <input type="text" name="forme_juridique" value="{{ old('forme_juridique', $entreprise->forme_juridique) }}">
    </p>
    <p>
        <label>Capital (FCFA)</label><br>
        <input type="number" name="capital" min="0" value="{{ old('capital', $entreprise->capital) }}">
    </p>
    <p>
        <label>Slogan / activité</label><br>
        <input type="text" name="slogan" size="60" value="{{ old('slogan', $entreprise->slogan) }}">
    </p>

    <h2>Adresse et contact</h2>
    <p>
        <label>Quartier</label><br>
        <input type="text" name="quartier" value="{{ old('quartier', $entreprise->quartier) }}">
    </p>
    <p>
        <label>Ville</label><br>
        <input type="text" name="ville" value="{{ old('ville', $entreprise->ville) }}">
    </p>
    <p>
        <label>Boîte postale</label><br>
        <input type="text" name="boite_postale" value="{{ old('boite_postale', $entreprise->boite_postale) }}">
    </p>
    <p>
        <label>E-mail (domaine de test, ex. contact@nst.example)</label><br>
        <input type="text" name="email" size="40" value="{{ old('email', $entreprise->email) }}">
    </p>
    <p>
        <label>Site web</label><br>
        <input type="text" name="site_web" size="40" value="{{ old('site_web', $entreprise->site_web) }}">
    </p>

    <h2>Identifiants fiscaux (suivis de « (fictif) »)</h2>
    <p>
        <label>NIU</label><br>
        <input type="text" name="niu" size="40" value="{{ old('niu', $entreprise->niu) }}">
    </p>
    <p>
        <label>RCCM</label><br>
        <input type="text" name="rccm" size="40" value="{{ old('rccm', $entreprise->rccm) }}">
    </p>

    <h2>Signataire</h2>
    <p>
        <label>Nom</label><br>
        <input type="text" name="signataire_nom" size="40" value="{{ old('signataire_nom', $entreprise->signataire_nom) }}">
    </p>
    <p>
        <label>Qualité</label><br>
        <input type="text" name="signataire_qualite" value="{{ old('signataire_qualite', $entreprise->signataire_qualite) }}">
    </p>

    <h2>Conditions générales</h2>
    <p>
        <label>Validité des devis (jours)</label><br>
        <input type="number" name="validite_devis_jours" min="1" max="365"
               value="{{ old('validite_devis_jours', $entreprise->validite_devis_jours ?? 30) }}">
    </p>
    <p>
        <label>Délais</label><br>
        <input type="text" name="delais" size="80" value="{{ old('delais', $entreprise->delais) }}">
    </p>
    <p>
        <label>Modes de paiement</label><br>
        <input type="text" name="modes_paiement" size="80" value="{{ old('modes_paiement', $entreprise->modes_paiement) }}">
    </p>
    <p>
        <label>Pénalités de retard</label><br>
        <input type="text" name="penalites_retard" size="80" value="{{ old('penalites_retard', $entreprise->penalites_retard) }}">
    </p>

    <h2>Logo, cachet et signature</h2>
    <p>
        <label>Logo (PNG, fond transparent)</label><br>
        @if ($entreprise->logo_png)
            <img class="apercu-identite" src="{{ Storage::disk('public')->url($entreprise->logo_png) }}" alt="Logo NST SARL"><br>
        @endif
        <input type="file" name="logo_png" accept="image/png">
    </p>
    <p>
        <label>Logo vectoriel (SVG, facultatif)</label><br>
        <input type="file" name="logo_svg" accept=".svg,image/svg+xml">
        @if ($entreprise->logo_svg)
            <img class="apercu-identite apercu-logo" src="{{ asset('storage/' . $entreprise->logo_svg) }}" alt="Logo vectoriel NST SARL">
            <small>Fichier enregistré : {{ $entreprise->logo_svg }}</small>
        @endif
    </p>
    <p>
        <label>Cachet (PNG, fond transparent)</label><br>
        @if ($entreprise->cachet_png)
            <img class="apercu-identite" src="{{ asset('storage/' . $entreprise->cachet_png) }}" alt="Cachet NST SARL"><br>
        @endif
        <input type="file" name="cachet_png" accept="image/png">
    </p>
    <p>
        <label>Signature (PNG, fond transparent)</label><br>
        @if ($entreprise->signature_png)
            <img class="apercu-identite" src="{{ asset('storage/' . $entreprise->signature_png) }}" alt="Signature"><br>
        @endif
        <input type="file" name="signature_png" accept="image/png">
    </p>

    <button type="submit">Enregistrer</button>
</form>

<h2>Téléphones</h2>
<ul>
    @forelse ($telephones as $telephone)
        <li>
            {{ $telephone->numero }}
            <form method="POST" action="/telephones/{{ $telephone->id_telephone }}" class="en-ligne"
                  onsubmit="return confirm('Supprimer ce numéro ?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="bouton-danger">Supprimer</button>
            </form>
        </li>
    @empty
        <li>Aucun téléphone.</li>
    @endforelse
</ul>

<form method="POST" action="/entreprise/telephones">
    @csrf
    <input type="text" name="numero" placeholder="+237 600 00 00 01">
    <button type="submit">Ajouter le téléphone</button>
</form>

<h2>Comptes de paiement</h2>
<ul>
    @forelse ($comptes as $compte)
        <li>
            {{ $compte->type_compte === 'BANQUE' ? 'Banque' : 'Mobile Money' }} –
            {{ $compte->etablissement }} – {{ $compte->numero_compte }}
            <form method="POST" action="/comptes/{{ $compte->id_compte }}" class="en-ligne"
                  onsubmit="return confirm('Supprimer ce compte ?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="bouton-danger">Supprimer</button>
            </form>
        </li>
    @empty
        <li>Aucun compte.</li>
    @endforelse
</ul>

<form method="POST" action="/entreprise/comptes">
    @csrf
    <select name="type_compte">
        <option value="BANQUE">Banque</option>
        <option value="MOBILE_MONEY">Mobile Money</option>
    </select>
    <input type="text" name="etablissement" placeholder="Banque ou opérateur">
    <input type="text" name="numero_compte" placeholder="RIB ou numéro">
    <button type="submit">Ajouter le compte</button>
</form>
@endsection
