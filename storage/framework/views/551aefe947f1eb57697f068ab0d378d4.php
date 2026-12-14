<?php $__env->startSection('titre', 'Facture'); ?>

<?php $__env->startSection('contenu'); ?>
<?php ($document = $facture->document); ?>
<?php ($peutGerer = in_array(auth()->user()->role, ['COMPTABLE', 'ADMINISTRATEUR'])); ?>
<?php ($modifiable = $peutGerer && $facture->statut_facture === 'BROUILLON'); ?>

<h1>Facture <?php echo e($document->numero ?? '(brouillon n° ' . $document->id_document . ')'); ?></h1>
<p><a href="/factures" class="lien-retour">← Liste des factures</a></p>
<p><a href="/factures/<?php echo e($facture->id_document); ?>/pdf" target="_blank">Télécharger le PDF</a></p>

<p>
    Statut : <?php echo $__env->make('partials.pastille', ['code' => $facture->statut_facture], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><br>
    Client : <a href="/clients/<?php echo e($document->client->id_client); ?>"><?php echo e($document->client->nom); ?></a><br>
    <?php if($facture->id_devis_origine): ?>
        Devis d'origine : <a href="/devis/<?php echo e($facture->id_devis_origine); ?>">voir le devis</a><br>
    <?php endif; ?>
    Créée le : <?php echo e($document->date_creation->format('d/m/Y')); ?><br>
    <?php if($document->date_emission): ?>
        Émise le : <?php echo e(\Carbon\Carbon::parse($document->date_emission)->format('d/m/Y')); ?><br>
    <?php endif; ?>
    Facturation : <?php echo e($document->adresseFacturation->quartier); ?>, <?php echo e($document->adresseFacturation->ville); ?><br>
    <?php if($document->adresseExecution): ?>
        Exécution : <?php echo e($document->adresseExecution->quartier); ?>, <?php echo e($document->adresseExecution->ville); ?><br>
    <?php endif; ?>
    TVA :
    <?php if($document->tauxTva): ?>
        <?php echo e($document->tauxTva->taux); ?> %
    <?php else: ?>
        Exonéré (<?php echo e($document->motif_exoneration); ?>)
    <?php endif; ?>
</p>

<?php if($peutGerer && $facture->statut_facture === 'BROUILLON'): ?>
    <form method="POST" action="/factures/<?php echo e($facture->id_document); ?>/emettre" class="en-ligne"
          onsubmit="return confirm('Émettre cette facture ? Elle ne pourra plus être modifiée.')">
        <?php echo csrf_field(); ?>
        <button type="submit">Émettre la facture</button>
    </form>
    <form method="POST" action="/factures/<?php echo e($facture->id_document); ?>" class="en-ligne"
          onsubmit="return confirm('Supprimer ce brouillon ?')">
        <?php echo csrf_field(); ?>
        <?php echo method_field('DELETE'); ?>
        <button type="submit" class="bouton-danger">Supprimer le brouillon</button>
    </form>
<?php endif; ?>

<?php echo $__env->make('partials.contenu_document', ['phraseLettres' => 'Arrêtée la présente facture à la somme de' ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php if($modifiable): ?>
    <?php echo $__env->make('partials.edition_document', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php endif; ?>

<?php if($peutGerer && $facture->statut_facture === 'ANNULEE_PAR_AVOIR'): ?>
    <form method="POST" action="/factures/<?php echo e($facture->id_document); ?>/rectifier" onsubmit="return cofirm('Créer une facture rectificative (copie modifiable de cette facture) ?')">
        <?php echo csrf_field(); ?>
        <button type="submit">Créer une facture rectificative</button>
    </form>
<?php endif; ?>

<?php $__currentLoopData = $facture->avoirs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $avoirLie): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <p>Avoir associé :
        <a href="/avoirs/<?php echo e($avoirLie->id_document); ?>"><?php echo e($avoirLie->document->numero ?? 'brouillon n° ' . $avoirLie->id_document); ?></a>
    </p>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

<?php if($peutGerer && in_array($facture->statut_facture, ['EMISE', 'PARTIELLEMENT_PAYEE', 'PAYEE']) && $solde->total_ttc - $solde->total_avoirs > 0): ?>
    <h3>Corriger par un avoir</h3>
    <p>L'avoir démarre comme une copie de la facture : tu pourras ensuite le modifier avant de l'émettre.</p>

    <?php if($solde->total_regle > 0): ?>
        <p style="color:orange">
            Cette facture a déjà reçu <?php echo e(number_format($solde->total_regle, 0, ',', ' ')); ?> FCFA de règlements :
            l'avoir ne les rembourse pas.
        </p>
    <?php endif; ?>

    <form method="POST" action="/factures/<?php echo e($facture->id_document); ?>/avoir"
          onsubmit="return confirm('Créer un avoir pour cette facture ?')">
        <?php echo csrf_field(); ?>
        <input type="text" name="motif" size="60" placeholder="Motif de l'avoir" value="<?php echo e(old('motif')); ?>">
        <button type="submit">Créer l'avoir</button>
        <?php $__errorArgs = ['motif'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
            <span style="color:red"><?php echo e($message); ?></span>
        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </form>
<?php endif; ?>

<h2>Règlements</h2>

<?php ($libelles = ['ESPECES' => 'Espèces', 'VIREMENT' => 'Virement', 'CHEQUE' => 'Chèque', 'MOBILE_MONEY' => 'Mobile Money']); ?>

<div class="table-defilante"><table>
    <thead>
        <tr>
            <th>Date</th>
            <th>Mode</th>
            <th>Référence</th>
            <th>Montant</th>
        </tr>
    </thead>
    <tbody>
        <?php $__empty_1 = true; $__currentLoopData = $reglements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reglement): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
                <td><?php echo e($reglement->date_reglement->format('d/m/Y')); ?></td>
                <td><?php echo e($libelles[$reglement->mode_reglement]); ?></td>
                <td><?php echo e($reglement->reference); ?></td>
                <td><?php echo e(number_format($reglement->montant, 0, ',', ' ')); ?> FCFA</td>
            </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr>
                <td colspan="4">Aucun règlement enregistré.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table></div>

<p>
    Total TTC : <?php echo e(number_format($solde->total_ttc, 0, ',', ' ')); ?> FCFA<br>
    <?php if($solde->total_avoirs > 0): ?>
        Avoirs émis : − <?php echo e(number_format($solde->total_avoirs, 0, ',', ' ')); ?> FCFA<br>
    <?php endif; ?>
    Total réglé : <?php echo e(number_format($solde->total_regle, 0, ',', ' ')); ?> FCFA<br>
    <?php if($solde->solde_restant < 0): ?>
        <strong style="color:red">
            Trop-perçu à rembourser : <?php echo e(number_format(-$solde->solde_restant, 0, ',', ' ')); ?> FCFA
        </strong>
    <?php else: ?>
        <strong>Reste à payer : <?php echo e(number_format($solde->solde_restant, 0, ',', ' ')); ?> FCFA</strong>
    <?php endif; ?>
</p>

<?php if($peutGerer && in_array($facture->statut_facture, ['EMISE', 'PARTIELLEMENT_PAYEE'])): ?>
    <h3>Enregistrer un règlement</h3>

    <form method="POST" action="/factures/<?php echo e($facture->id_document); ?>/reglements">
        <?php echo csrf_field(); ?>

        <p>
            <label>Date</label><br>
            <input type="date" name="date_reglement" value="<?php echo e(old('date_reglement', now()->toDateString())); ?>">
        </p>

        <p>
            <label>Montant (FCFA)</label><br>
            <input type="number" name="montant" min="1" value="<?php echo e(old('montant', (int) $solde->solde_restant)); ?>">
        </p>

        <p>
            <label>Mode de règlement</label><br>
            <select name="mode_reglement">
                <?php $__currentLoopData = $libelles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $libelle): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($code); ?>" <?php if(old('mode_reglement') == $code): echo 'selected'; endif; ?>><?php echo e($libelle); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </p>

        <p>
            <label>Référence (n° de chèque, de virement, de transaction...)</label><br>
            <input type="text" name="reference" value="<?php echo e(old('reference')); ?>">
        </p>

        <button type="submit">Enregistrer le règlement</button>
    </form>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.gestion', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/factures/voir.blade.php ENDPATH**/ ?>