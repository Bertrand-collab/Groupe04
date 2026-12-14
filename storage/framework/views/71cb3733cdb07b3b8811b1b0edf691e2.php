<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $__env->yieldContent('titre', 'Connexion'); ?></title>
    <?php echo $__env->make('partials.style-gestion', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>
<body class="page-connexion">
    <div class="carte-connexion">
        <?php ($entrepriseGestion = \App\Models\Entreprise::courante()); ?>
        <div class="marque"><?php echo e($entrepriseGestion->raison_sociale ?? 'Gestion des devis et factures'); ?></div>
        <?php echo $__env->yieldContent('contenu'); ?>
        <div class="pied">Projet pédagogique ENSPY – sans valeur commerciale ni fiscale</div>
    </div>
</body>
</html>
<?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/layouts/auth.blade.php ENDPATH**/ ?>