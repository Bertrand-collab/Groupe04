<?php $__env->startSection('titre', 'Client'); ?>

<?php $__env->startSection('contenu'); ?>
<h1>Clients</h1>

<p class="barre-actions"><a href="/clients/creer" class="bouton">+ Nouveau client</a></p>
<div class="table-defilante"><table>
    <thead>
        <tr>
            <th>Code</th>
            <th>Type</th>
            <th>Nom</th>
            <th>NIU</th>
            <th>Téléphone</th>
            <th>Email</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php $__empty_1 = true; $__currentLoopData = $clients; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $client): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <tr>
            <td><a href="/clients/<?php echo e($client->id_client); ?>"><?php echo e($client->code_client); ?></a></td>
            <td><?php echo e($client->type_client); ?></td>
            <td><?php echo e($client->nom); ?></td>
            <td><?php echo e($client->niu); ?></td>
            <td><?php echo e($client->telephone); ?></td>
            <td><?php echo e($client->email); ?></td>
            <td>
                <a href="/clients/<?php echo e($client->id_client); ?>/modifier">Modifier</a>

                <?php if(auth()->user()->role === 'ADMINISTRATEUR'): ?>
                    <form method="POST" action="/clients/<?php echo e($client->id_client); ?>" class="en-ligne" onsubmit="return confirm('Supprimer ce client ?')">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('DELETE'); ?>
                        <button type="submit" class="bouton-danger">Supprimer</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <tr>
            <td colspan="7">Aucun client enregistré.</td>
        </tr>
        <?php endif; ?>
    </tbody>
</table></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.gestion', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/clients/index.blade.php ENDPATH**/ ?>