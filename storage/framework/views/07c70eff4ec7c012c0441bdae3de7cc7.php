<?php $__env->startSection('titre', 'Commandes en ligne'); ?>

<?php $__env->startSection('contenu'); ?>
<h1>Commandes en ligne</h1>

<div class="table-defilante"><table>
    <tr><th>Facture</th><th>Client</th><th>Réception</th><th class="droite">Total TTC</th><th>Reste à payer</th><th>Statut</th></tr>
    <?php $__empty_1 = true; $__currentLoopData = $commandes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <tr>
            <td><a href="/factures/<?php echo e($c->id_document); ?>"><?php echo e($c->numero); ?></a></td>
            <td><?php echo e($c->client); ?> <?php echo e($c->telephone); ?></td>
            <td><?php echo e($c->mode_livraison === 'RETRAIT' ? 'Retrait' : 'Livraison : ' . $c->quartier . ', ' . $c->ville); ?></td>
            <td class="droite"><?php echo number_format((float) ($c->total_ttc), 0, ',', ' ') . ' FCFA'; ?></td>
            <td class="droite"><?php echo number_format((float) (max(0, $c->solde_restant)), 0, ',', ' ') . ' FCFA'; ?></td>
            <td>
                <form method="POST" action="/commandes-en-ligne/<?php echo e($c->id_document); ?>/statut">
                    <?php echo csrf_field(); ?>
                    <select name="statut_commande">
                        <?php $__currentLoopData = ['A_PREPARER', 'EN_PREPARATION', 'EXPEDIEE', 'LIVREE', 'ANNULEE']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($s); ?>" <?php if($c->statut_commande === $s): echo 'selected'; endif; ?>><?php echo e(\App\Support\Libelles::texte($s)); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <button type="submit">OK</button>
                </form>
            </td>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <tr><td colspan="6">Aucune commande en ligne.</td></tr>
    <?php endif; ?>
</table></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.gestion', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/staff/commandes.blade.php ENDPATH**/ ?>