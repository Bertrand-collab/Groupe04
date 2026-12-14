<?php $__env->startSection('titre', $rapport['code'] . ' – ' . $rapport['titre']); ?>

<?php $__env->startSection('contenu'); ?>
    <a href="/rapports" class="lien-retour">← Tous les rapports</a>

    <h1><?php echo e($rapport['code']); ?>. <?php echo e($rapport['titre']); ?></h1>
    <p><strong>Question :</strong> <?php echo e($rapport['question']); ?></p>
    <p class="petit"><strong>Méthode :</strong> <?php echo e($rapport['methode']); ?></p>

    
    <?php if($anomalies !== null): ?>
        <?php if($anomalies === 0): ?>
            <div class="alerte alerte-succes">Numérotation saine : aucun trou, aucun doublon.</div>
        <?php else: ?>
            <div class="alerte alerte-erreur"><?php echo e($anomalies); ?> série(s) avec un trou ou un doublon : à vérifier.</div>
        <?php endif; ?>
    <?php endif; ?>

    <p class="barre-actions">
        <a href="/rapports/<?php echo e(strtolower($rapport['code'])); ?>/csv" class="bouton">Télécharger en CSV</a>
        <span class="petit"><?php echo e(count($lignes)); ?> ligne(s)</span>
    </p>

    <div class="table-defilante">
        <table>
            <thead>
                <tr>
                    <?php $__currentLoopData = $rapport['colonnes']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $col): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <th class="<?php echo e(in_array($col['type'], ['montant', 'entier', 'quantite', 'pourcent']) ? 'droite' : ''); ?>"><?php echo e($col['libelle']); ?></th>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $lignes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ligne): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <?php $__currentLoopData = $rapport['colonnes']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $col): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <td class="<?php echo e(in_array($col['type'], ['montant', 'entier', 'quantite', 'pourcent']) ? 'droite' : ''); ?>"><?php echo e(\App\Support\Rapports::formater($ligne->{$col['champ']}, $col['type'])); ?></td>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="<?php echo e(count($rapport['colonnes'])); ?>" class="vide">Aucun résultat pour le moment.</td></tr>
                <?php endif; ?>
            </tbody>
            <?php if(count($totaux) > 0 && count($lignes) > 0): ?>
                <tfoot>
                    <tr>
                        <?php $__currentLoopData = $rapport['colonnes']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $col): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <td class="<?php echo e(in_array($col['type'], ['montant', 'entier', 'quantite', 'pourcent']) ? 'droite' : ''); ?>">
                                <?php if(isset($totaux[$col['champ']])): ?>
                                    <?php echo e(\App\Support\Rapports::formater($totaux[$col['champ']], $col['type'])); ?>

                                <?php elseif($i === 0): ?>
                                    Total
                                <?php endif; ?>
                            </td>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>

    
    <details class="carte">
        <summary>Voir la requête SQL</summary>
        <pre style="overflow-x:auto"><?php echo e($rapport['sql']); ?></pre>
    </details>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.gestion', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/rapports/voir.blade.php ENDPATH**/ ?>