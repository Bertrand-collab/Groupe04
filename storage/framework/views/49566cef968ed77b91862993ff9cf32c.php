<?php $__env->startSection('titre', 'Rapports'); ?>

<?php $__env->startSection('contenu'); ?>
    <h1>Rapports métier</h1>
    <p>Les dix requêtes de <code>05_requetes_metier.sql</code>, calculées en direct par la base de données.</p>

    <div class="grille-deux">
        <?php $__currentLoopData = $rapports; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <section class="carte">
                <h2><?php echo e($r['code']); ?>. <?php echo e($r['titre']); ?></h2>
                <p><?php echo e($r['question']); ?></p>
                <p class="barre-actions">
                    <a href="/rapports/<?php echo e(strtolower($r['code'])); ?>" class="bouton">Ouvrir</a>
                    <a href="/rapports/<?php echo e(strtolower($r['code'])); ?>/csv" class="bouton bouton-secondaire">CSV</a>
                </p>
            </section>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.gestion', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/rapports/index.blade.php ENDPATH**/ ?>