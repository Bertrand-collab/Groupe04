<?php $__env->startSection('titre', 'Catalogue'); ?>

<?php $__env->startSection('contenu'); ?>
    <h1>Catalogue</h1>

    <form method="GET" action="/catalogue" class="filtres">
        <input type="search" name="q" value="<?php echo e($filtres['q'] ?? ''); ?>" placeholder="Rechercher un article…">
        <select name="famille">
            <option value="">Toutes les familles</option>
            <?php $__currentLoopData = $familles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($f->id_famille); ?>" <?php if((string) ($filtres['famille'] ?? '') === (string) $f->id_famille): echo 'selected'; endif; ?>><?php echo e($f->libelle); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <button type="submit" class="bouton">Filtrer</button>
    </form>

    <div class="grille">
        <?php $__empty_1 = true; $__currentLoopData = $articles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <article class="carte">
                <p class="carte-famille"><?php echo e($a->famille->libelle); ?></p>
                <h2><a href="/catalogue/<?php echo e($a->id_article); ?>"><?php echo e($a->designation); ?></a></h2>
                <p class="carte-ref">Réf. <?php echo e($a->reference); ?> · par <?php echo e($a->unite->code_unite); ?></p>
                <p class="prix"><?php echo number_format((float) ($a->prix_unitaire_ht), 0, ',', ' ') . ' FCFA'; ?> <small>HT</small></p>
                <p class="prix-ttc">≈ <?php echo number_format((float) (\App\Support\Panier::ttc($a->prix_unitaire_ht, $taux)), 0, ',', ' ') . ' FCFA'; ?> TTC</p>

                <form method="POST" action="/panier/ajouter" class="formulaire-en-ligne">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="id_article" value="<?php echo e($a->id_article); ?>">
                    <input type="number" name="quantite" value="1" min="1" max="9999" class="quantite">
                    <button type="submit" class="bouton">Ajouter</button>
                </form>
            </article>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p>Aucun article ne correspond à votre recherche.</p>
        <?php endif; ?>
    </div>

    <?php echo e($articles->links()); ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.client', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/catalogue/index.blade.php ENDPATH**/ ?>