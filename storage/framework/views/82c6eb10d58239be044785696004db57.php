<?php $__env->startSection('titre', 'Familles du catalogue'); ?>

<?php $__env->startSection('contenu'); ?>
<div class="titre-section">
    <div>
        <h1>Familles du catalogue</h1>
        <p class="texte-secondaire">Classez les articles dans les catégories fixes de NST SARL.</p>
    </div>
    <a href="/familles/creer" class="bouton">+ Nouvelle famille</a>
</div>

<div class="carte">
    <p><strong>Catégories disponibles :</strong> Fournitures, Prestations et Services. Elles sont fixes ; seules les familles sont administrables.</p>
    <div class="table-defilante">
        <table>
            <thead><tr><th>Code</th><th>Famille</th><th>Catégorie</th><th>Type métier</th><th>Articles</th><th>État</th><th>Actions</th></tr></thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $familles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $famille): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><?php echo e($famille->code_famille); ?></td>
                    <td><?php echo e($famille->libelle); ?></td>
                    <td><?php echo e($famille->categorie->libelle); ?></td>
                    <td><?php echo e(['FOURNITURE' => 'Fourniture', 'PRESTATION' => 'Prestation', 'MAIN_OEUVRE' => 'Main-d’œuvre'][$famille->type_famille] ?? $famille->type_famille); ?></td>
                    <td><?php echo e($famille->articles_count); ?></td>
                    <td><span class="pastille <?php echo e($famille->est_active ? 'statut-accepte' : 'statut-refuse'); ?>"><?php echo e($famille->est_active ? 'Active' : 'Archivée'); ?></span></td>
                    <td class="actions-tableau">
                        <a href="/familles/<?php echo e($famille->id_famille); ?>/modifier">Modifier</a>
                        <?php if($famille->est_active): ?>
                            <form method="POST" action="/familles/<?php echo e($famille->id_famille); ?>/desactiver" onsubmit="return confirm('Archiver cette famille ? Les articles et documents existants seront conservés.');">
                                <?php echo csrf_field(); ?>
                                <button class="lien-danger" type="submit">Archiver</button>
                            </form>
                        <?php else: ?>
                            <form method="POST" action="/familles/<?php echo e($famille->id_famille); ?>/reactiver">
                                <?php echo csrf_field(); ?>
                                <button class="lien-action" type="submit">Réactiver</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="7" class="vide">Aucune famille enregistrée.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.gestion', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/familles/index.blade.php ENDPATH**/ ?>