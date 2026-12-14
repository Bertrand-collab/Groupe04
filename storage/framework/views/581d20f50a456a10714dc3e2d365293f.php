
<?php
    $textes = [
        'BROUILLON' => 'Brouillon', 'ENVOYE' => 'Envoyé', 'ACCEPTE' => 'Accepté', 'REFUSE' => 'Refusé', 'EXPIRE' => 'Expiré',
        'EMISE' => 'Émise', 'PARTIELLEMENT_PAYEE' => 'Partiellement payée', 'PAYEE' => 'Payée',
        'ANNULEE_PAR_AVOIR' => 'Annulée par avoir',
    ];
?>
<span class="pastille statut-<?php echo e(strtolower(str_replace('_', '-', $code))); ?>"><?php echo e($textes[$code] ?? $code); ?></span>
<?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/partials/pastille.blade.php ENDPATH**/ ?>