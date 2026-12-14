<?php
    $utilisateur = auth()->user();
    $role = $utilisateur->role ?? '';
    $entrepriseGestion = \App\Models\Entreprise::courante();

    // Liste des adresses (GET) connues : permet de n'afficher un lien que si la page existe
    $adresses = array_keys(\Illuminate\Support\Facades\Route::getRoutes()->get('GET'));
    $existe = fn (string $adresse) => in_array($adresse, $adresses, true);
    $estUn  = fn (string ...$roles) => in_array($role, $roles, true);

    // Un lien du menu : texte, adresse, motif pour savoir s'il est « actif »
    $actif = fn (string $motif) => request()->is($motif) ? 'actif' : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <title><?php echo $__env->yieldContent('titre', 'Gestion'); ?> – <?php echo e($entrepriseGestion->sigle ?? 'Gestion'); ?></title>
    <?php echo $__env->make('partials.style-gestion', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>
<body class="gestion">


<input type="checkbox" id="menu-bascule" class="menu-bascule">

<div class="cadre-app">
    <aside class="barre-laterale">
        <a href="/tableau-de-bord" class="marque-gestion">
            <?php echo e($entrepriseGestion->sigle ?? 'Gestion'); ?>

            <small><?php echo e($entrepriseGestion->raison_sociale ?? ''); ?></small>
        </a>

        <a href="/tableau-de-bord" class="lien-menu <?php echo e($actif('tableau-de-bord*')); ?>">Tableau de bord</a>

        <div class="groupe-menu">Ventes</div>
        <a href="/clients"  class="lien-menu <?php echo e($actif('clients*')); ?>">Clients</a>
        <a href="/devis"    class="lien-menu <?php echo e($actif('devis*')); ?>">Devis</a>
        <a href="/factures" class="lien-menu <?php echo e($actif('factures*')); ?>">Factures</a>
        <a href="/avoirs"   class="lien-menu <?php echo e($actif('avoirs*')); ?>">Avoirs</a>

        <div class="groupe-menu">Catalogue</div>
        <a href="/articles" class="lien-menu <?php echo e($actif('articles*')); ?>">Articles</a>
        <?php if($estUn('ADMINISTRATEUR')): ?>
            <a href="/familles" class="lien-menu <?php echo e($actif('familles*')); ?>">Familles</a>
        <?php endif; ?>

        <?php if($estUn('COMPTABLE', 'ADMINISTRATEUR') && ($existe('commandes-en-ligne') || $existe('exports/documents') || $existe('rapports'))): ?>
            <div class="groupe-menu">Comptabilité</div>
            <?php if($existe('commandes-en-ligne')): ?>
                <a href="/commandes-en-ligne" class="lien-menu <?php echo e($actif('commandes-en-ligne*')); ?>">Commandes en ligne</a>
            <?php endif; ?>
            <?php if($existe('exports/documents')): ?>
                <a href="/exports/documents" class="lien-menu <?php echo e($actif('exports*')); ?>">Export CSV</a>
                <?php if($existe('rapports')): ?>
                    <a href="/rapports" class="lien-menu <?php echo e($actif('rapports*')); ?>">Rapports</a>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>

        <?php if($estUn('ADMINISTRATEUR')): ?>
            <div class="groupe-menu">Administration</div>
            <?php if($existe('journal')): ?>
                <a href="/journal" class="lien-menu <?php echo e($actif('journal*')); ?>">Journal d'audit</a>
            <?php endif; ?>
            <a href="/entreprise" class="lien-menu <?php echo e($actif('entreprise*')); ?>">Entreprise</a>
        <?php endif; ?>

        <?php if($existe('catalogue')): ?>
            <div class="groupe-menu">Boutique</div>
            <a href="/catalogue" class="lien-menu" target="_blank">Voir la boutique ↗</a>
        <?php endif; ?>
    </aside>

    <div class="zone-principale">
        <header class="barre-haute">
            <label for="menu-bascule" class="burger" aria-label="Ouvrir le menu">☰</label>
            <span class="titre-page"><?php echo $__env->yieldContent('titre', 'Gestion'); ?></span>

            <div class="utilisateur">
                <span><?php echo e($utilisateur->nom_complet ?? ''); ?> <span class="pastille"><?php echo e($role); ?></span></span>
                <form method="POST" action="/deconnexion">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="bouton-secondaire">Se déconnecter</button>
                </form>
            </div>
        </header>

        <main class="contenu">
            
            <?php if(session('succes')): ?>
                <div class="alerte alerte-succes"><?php echo e(session('succes')); ?></div>
            <?php endif; ?>
            <?php if(session('erreur')): ?>
                <div class="alerte alerte-erreur"><?php echo e(session('erreur')); ?></div>
            <?php endif; ?>
            <?php if($errors->any()): ?>
                <div class="alerte alerte-erreur">
                    <ul>
                        <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $erreur): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li><?php echo e($erreur); ?></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
            <?php endif; ?>

            
            <?php echo $__env->yieldContent('contenu'); ?>
        </main>
    </div>
</div>
</body>
</html>
<?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/layouts/gestion.blade.php ENDPATH**/ ?>