<p>Bonjour {{ $document->client->nom }},</p>

<p>Veuillez trouver ci-joint votre {{ mb_strtolower($libelle) }} n° {{ $document->numero }}.</p>

<p>Cordialement,<br>{{ \App\Models\Entreprise::courante()->raison_sociale }}</p>

<p><small>Document généré dans le cadre d'un projet pédagogique ENSPY – sans valeur commerciale ni fiscale.</small></p>
