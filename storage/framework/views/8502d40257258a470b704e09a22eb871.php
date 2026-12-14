<?php $__env->startSection('titre', 'Avoirs'); ?>

<?php $__env->startSection('contenu'); ?>
<h1>Avoirs</h1>

<p>Pour créer un avoir, ouvre une facture émise.</p>

<div class="table-defilante"><table>
    <thead>
        <tr>
            <th>Numéro</th>
            <th>Client</th>
            <th>Facture corrigée</th>
            <th>État</th>
        </tr>
    </thead>
    <tbody>
        <?php $__empty_1 = true; $__currentLoopData = $avoirs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
                <td>
                    <a href="/avoirs/<?php echo e($a->id_document); ?>">
                        <?php echo e($a->document->numero ?? 'Brouillon n° ' . $a->id_document); ?>

                    </a>
                </td>
                <td><?php echo e($a->document->client->nom); ?></td>
                <td><?php echo e($a->factureCorrigee->document->numero); ?></td>
                <td><?php echo e($a->document->estEmis() ? 'Émis' : 'Brouillon'); ?></td>
            </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr>
                <td colspan="4">Aucun avoir.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.gestion', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/avoirs/index.blade.php ENDPATH**/ ?>