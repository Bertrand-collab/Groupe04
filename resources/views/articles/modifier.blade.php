@extends('layouts.gestion')
@section('titre', 'Modifier l’article')
@section('contenu')
<h1>Modifier l’article</h1>
<div class="carte formulaire-carte">
    <form method="POST" action="/articles/{{ $article->id_article }}" enctype="multipart/form-data">
        @method('PUT')
        @include('articles._formulaire')
    </form>
</div>
@endsection
