<?php $__env->startSection('titre', 'Export CSV'); ?>

<?php $__env->startSection('contenu'); ?>
<h1>Export des documents émis (CSV)</h1>

<div class="carte">
<form method="GET" action="/exports/documents/telecharger">
    Du <input type="date" name="du" value="<?php echo e(old('du', $du)); ?>" required>
    au <input type="date" name="au" value="<?php echo e(old('au', $au)); ?>" required>
    <button type="submit">Télécharger le CSV</button>
</form>
</div>

<p>Le fichier contient les devis, factures et avoirs émis sur la période. Les avoirs sont en négatif.
   Ouvrez-le avec Excel : accents et séparateur « ; » sont prévus.</p>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.gestion', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/exports/documents.blade.php ENDPATH**/ ?>