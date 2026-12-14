<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Vérification d'un document</title>
</head>
<body>
    <h1>Vérification d'un document</h1>

    @if ($authentique)
        <p><strong>Document authentique.</strong> Son contenu correspond à celui enregistré à l'émission.</p>
        <ul>
            <li>Numéro : {{ $document->numero }}</li>
            <li>Type : {{ $document->type_document }}</li>
            <li>Date d'émission : {{ \Carbon\Carbon::parse($document->date_emission)->format('d/m/Y') }}</li>
            <li>Total TTC : {{ number_format((float) $totaux->total_ttc, 0, ',', ' ') }} FCFA</li>
        </ul>
    @else
        <p><strong>Document non reconnu ou modifié.</strong>
           Le numéro « {{ $numero }} » et l'empreinte fournie ne correspondent à aucun document émis.</p>
    @endif

    <p><small>Document généré dans le cadre d'un projet pédagogique ENSPY – sans valeur commerciale ni fiscale.</small></p>
</body>
</html>
