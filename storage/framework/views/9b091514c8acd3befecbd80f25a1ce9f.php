<?php $__env->startSection('titre', 'Devis'); ?>

<?php $__env->startSection('contenu'); ?>
<h1>Devis</h1>

<p>Pour créer un devis, ouvre la fiche d'un client.</p>

<div class="table-defilante"><table>
    <thead>
        <tr>
            <th>Numéro</th>
            <th>Client</th>
            <th>Créé le</th>
            <th>Statut</th>
        </tr>
    </thead>
    <tbody>
        <?php $__empty_1 = true; $__currentLoopData = $devis; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
                <td>
                    <a href="/devis/<?php echo e($d->id_document); ?>">
                        <?php echo e($d->document->numero ?? 'Brouillon n° ' . $d->id_document); ?>

                    </a>
                </td>
                <td><?php echo e($d->document->client->nom); ?></td>
                <td><?php echo e($d->document->date_creation->format('d/m/Y')); ?></td>
                <td><?php echo $__env->make('partials.pastille', ['code' => $d->statut_devis], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
            </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr>
                <td colspan="4">Aucun devis.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.gestion', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/devis/index.blade.php ENDPATH**/ ?>