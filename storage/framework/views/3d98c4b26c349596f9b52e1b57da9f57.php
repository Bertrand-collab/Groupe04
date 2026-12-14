<?php $__env->startSection('titre', 'Factures'); ?>

<?php $__env->startSection('contenu'); ?>
<h1>Factures</h1>

<p>Pour créer une facture, convertis un devis accepté depuis sa fiche.</p>

<div class="table-defilante"><table>
    <thead>
        <tr>
            <th>Numéro</th>
            <th>Client</th>
            <th>Créée le</th>
            <th>Statut</th>
        </tr>
    </thead>
    <tbody>
        <?php $__empty_1 = true; $__currentLoopData = $factures; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
                <td>
                    <a href="/factures/<?php echo e($f->id_document); ?>">
                        <?php echo e($f->document->numero ?? 'Brouillon n° ' . $f->id_document); ?>

                    </a>
                </td>
                <td><?php echo e($f->document->client->nom); ?></td>
                <td><?php echo e($f->document->date_creation->format('d/m/Y')); ?></td>
                <td><?php echo $__env->make('partials.pastille', ['code' => $f->statut_facture], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
            </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr>
                <td colspan="4">Aucune facture.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.gestion', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/factures/index.blade.php ENDPATH**/ ?>