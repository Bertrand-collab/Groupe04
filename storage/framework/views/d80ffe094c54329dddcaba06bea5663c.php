<?php ($modifiable = $modifiable ?? false); ?>

<h2>Contenu</h2>

<?php $__empty_1 = true; $__currentLoopData = $sections; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $section): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <h3><?php echo e($section->numero_ordre); ?>. <?php echo e($section->titre); ?></h3>

    <table border="1" cellpadding="6">
        <thead>
            <tr>
                <th>N°</th>
                <th>Désignation</th>
                <th>Quantité</th>
                <th>Prix unitaire HT</th>
                <th>Montant HT</th>
                <?php if($modifiable): ?>
                    <th></th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php $__empty_2 = true; $__currentLoopData = $section->lignes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ligne): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_2 = false; ?>
                <tr>
                    <td><?php echo e($ligne->numero_ordre); ?></td>
                    <td><?php echo e($ligne->article->designation); ?></td>
                    <td>
                        <?php if($ligne->detailMo): ?>
                            <?php echo e((float) $ligne->detailMo->nb_jours); ?> j × <?php echo e($ligne->detailMo->nb_personnes); ?> pers.
                        <?php else: ?>
                            <?php echo e((float) $ligne->quantite); ?> <?php echo e($ligne->article->unite->code_unite); ?>

                        <?php endif; ?>
                    </td>
                    <td><?php echo e(number_format($ligne->prix_unitaire_applique, 0, ',', ' ')); ?></td>
                    <td><?php echo e(number_format($montants[$ligne->id_ligne] ?? 0, 0, ',', ' ')); ?></td>
                    <?php if($modifiable): ?>
                        <td>
                            <form method="POST" action="/lignes/<?php echo e($ligne->id_ligne); ?>" style="display:inline"
                                  onsubmit="return confirm('Supprimer cette ligne ?')">
                                <?php echo csrf_field(); ?>
                                <?php echo method_field('DELETE'); ?>
                                <button type="submit">Supprimer</button>
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_2): ?>
                <tr>
                    <td colspan="<?php echo e($modifiable ? 6 : 5); ?>">Aucune ligne dans cette section.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <p>
        <strong>Sous-total : <?php echo e(number_format($sousTotaux[$section->id_section] ?? 0, 0, ',', ' ')); ?> FCFA</strong>
        <?php if($modifiable): ?>
            <form method="POST" action="/sections/<?php echo e($section->id_section); ?>" style="display:inline"
                  onsubmit="return confirm('Supprimer cette section et toutes ses lignes ?')">
                <?php echo csrf_field(); ?>
                <?php echo method_field('DELETE'); ?>
                <button type="submit">Supprimer la section</button>
            </form>
        <?php endif; ?>
    </p>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <p>Aucune section pour le moment.</p>
<?php endif; ?>

<h2>Totaux</h2>
<p>
    Total brut HT : <?php echo e(number_format($totaux->total_brut_ht, 0, ',', ' ')); ?> FCFA<br>
    Remise
    <?php if($document->remise_type === 'POURCENT'): ?>
        (<?php echo e($document->remise_valeur); ?> %)
    <?php endif; ?>
    : <?php echo e(number_format($totaux->montant_remise, 0, ',', ' ')); ?> FCFA<br>
    Net HT : <?php echo e(number_format($totaux->net_ht, 0, ',', ' ')); ?> FCFA<br>
    TVA : <?php echo e(number_format($totaux->montant_tva, 0, ',', ' ')); ?> FCFA<br>
    <strong>Total TTC : <?php echo e(number_format($totaux->total_ttc, 0, ',', ' ')); ?> FCFA</strong>
</p>

<p>
    <?php echo e($phraseLettres); ?> :
    <em><?php echo e(\App\Support\MontantEnLettres::enFrancsCfa((int) $totaux->total_ttc)); ?></em>
</p><?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/partials/contenu_document.blade.php ENDPATH**/ ?>