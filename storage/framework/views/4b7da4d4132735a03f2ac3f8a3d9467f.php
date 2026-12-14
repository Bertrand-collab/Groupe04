<?php ($entreprise = \App\Models\Entreprise::courante()); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <title><?php echo $__env->yieldContent('titre', 'Boutique'); ?> – <?php echo e($entreprise->sigle ?? $entreprise->raison_sociale ?? 'Boutique'); ?></title>
    <?php echo $__env->make('partials.style-client', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>
<body>
<header class="entete">
    <a href="/catalogue" class="marque"><?php echo e($entreprise->sigle ?? $entreprise->raison_sociale ?? 'Boutique'); ?></a>

    <nav class="menu">
        <a href="/catalogue">Catalogue</a>
        <a href="/panier">Panier (<?php echo e(\App\Support\Panier::nombreArticles()); ?>)</a>

        
        <?php if(auth()->guard('client')->check()): ?>
            <a href="/espace-client">Mon espace</a>
            <form method="POST" action="/espace-client/deconnexion" class="formulaire-en-ligne">
                <?php echo csrf_field(); ?>
                <button type="submit" class="lien">Se déconnecter</button>
            </form>
        <?php else: ?>
            <a href="/espace-client/connexion">Connexion</a>
            <a href="/espace-client/inscription" class="bouton">Créer un compte</a>
        <?php endif; ?>
    </nav>
</header>

<main class="contenu">
    <?php if(session('succes')): ?>
        <div class="alerte alerte-succes"><?php echo e(session('succes')); ?></div>
    <?php endif; ?>
    <?php if(session('erreur')): ?>
        <div class="alerte alerte-erreur"><?php echo e(session('erreur')); ?></div>
    <?php endif; ?>

    
    <?php echo $__env->yieldContent('contenu'); ?>
</main>

<footer class="pied-page">
    Document généré dans le cadre d'un projet pédagogique ENSPY – sans valeur commerciale ni fiscale.
</footer>
</body>
</html>
<?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/layouts/client.blade.php ENDPATH**/ ?>