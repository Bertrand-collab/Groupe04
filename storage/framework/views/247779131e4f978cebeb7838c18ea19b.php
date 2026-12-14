<?php $__env->startSection('titre', 'Tableau de bord'); ?>

<?php $__env->startSection('contenu'); ?>
    <?php
        $role = auth()->user()->role;
        $voitFinance  = in_array($role, ['COMPTABLE', 'ADMINISTRATEUR']);
        $voitDevis    = in_array($role, ['COMMERCIAL', 'ADMINISTRATEUR']);
        $moisCourant  = $caMensuel->firstWhere('mois', now()->startOfMonth()->toDateString());
        $total12Mois  = (int) $caMensuel->sum('ca_net_ht');
        $montantEchu  = (int) $facturesEchues->sum('solde_restant');
    ?>

    <h1>Bonjour <?php echo e(auth()->user()->nom_complet); ?></h1>

    
    <div class="grille-stats">
        <?php if($voitFinance): ?>
            <div class="stat">
                <div class="stat-valeur"><?php echo number_format((float) ($moisCourant->ca_net_ht ?? 0), 0, ',', ' ') . ' FCFA'; ?></div>
                <div class="stat-etiquette">CA net HT du mois en cours</div>
            </div>
            <div class="stat">
                <div class="stat-valeur"><?php echo number_format((float) ($total12Mois), 0, ',', ' ') . ' FCFA'; ?></div>
                <div class="stat-etiquette">CA net HT sur 12 mois</div>
            </div>
            <div class="stat <?php echo e($facturesEchues->isNotEmpty() ? 'alerte-stat' : ''); ?>">
                <div class="stat-valeur"><?php echo e($facturesEchues->count()); ?></div>
                <div class="stat-etiquette">facture(s) échue(s) impayée(s) – <?php echo number_format((float) ($montantEchu), 0, ',', ' ') . ' FCFA'; ?></div>
            </div>
        <?php endif; ?>
        <?php if($voitDevis): ?>
            <div class="stat <?php echo e($devisEnAttente->isNotEmpty() ? 'attention-stat' : ''); ?>">
                <div class="stat-valeur"><?php echo e($devisEnAttente->count()); ?></div>
                <div class="stat-etiquette">devis à relancer (plus de 15 jours)</div>
            </div>
        <?php endif; ?>
    </div>

    <?php if($voitFinance): ?>
        <div class="grille-deux">
            <section class="carte">
                <h2>Chiffre d'affaires net HT par mois</h2>
                <?php if($caMensuel->isEmpty()): ?>
                    <p class="vide">Aucune facture émise pour le moment.</p>
                <?php else: ?>
                    <table class="barres">
                        <?php $__currentLoopData = $caMensuel; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td style="width:4.5rem"><?php echo e(\Carbon\Carbon::parse($m->mois)->format('m/Y')); ?></td>
                                <td>
                                    <div class="barre-fond">
                                        
                                        <div class="barre-valeur" style="<?php echo \Illuminate\Support\Arr::toCssStyles(['width: ' . max(2, round(100 * $m->ca_net_ht / $maxMois)) . '%']) ?>"></div>
                                    </div>
                                </td>
                                <td class="droite" style="width:9rem"><?php echo number_format((float) ($m->ca_net_ht), 0, ',', ' ') . ' FCFA'; ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </table>
                <?php endif; ?>
            </section>

            <section class="carte">
                <h2>Top 5 clients</h2>
                <div class="table-defilante">
                    <table>
                        <thead><tr><th>Client</th><th class="droite">CA net HT</th></tr></thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $topClients; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td><a href="/clients/<?php echo e($c->id_client); ?>"><?php echo e($c->nom); ?></a></td>
                                    <td class="droite"><?php echo number_format((float) ($c->ca_net_ht), 0, ',', ' ') . ' FCFA'; ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr><td colspan="2" class="vide">Aucune donnée.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <section class="carte">
            <h2>Factures impayées échues</h2>
            <div class="table-defilante">
                <table>
                    <thead>
                        <tr><th>Facture</th><th>Client</th><th>Échéance</th><th>Retard</th><th class="droite">Reste à payer</th></tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $facturesEchues; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td><a href="/factures/<?php echo e($f->id_document); ?>"><?php echo e($f->numero); ?></a></td>
                                <td><?php echo e($f->client); ?></td>
                                <td><?php echo e(\Carbon\Carbon::parse($f->echeance)->format('d/m/Y')); ?></td>
                                <td><span class="pastille statut-refuse"><?php echo e($f->jours_de_retard); ?> j</span></td>
                                <td class="droite"><?php echo number_format((float) ($f->solde_restant), 0, ',', ' ') . ' FCFA'; ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="5" class="vide">Aucune facture en retard.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <?php if($voitDevis): ?>
        <section class="carte">
            <h2>Devis en attente de réponse depuis plus de 15 jours</h2>
            <div class="table-defilante">
                <table>
                    <thead>
                        <tr><th>Devis</th><th>Client</th><th>Envoyé le</th><th>Depuis</th><th>Valable jusqu'au</th><th class="droite">Total TTC</th></tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $devisEnAttente; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td><a href="/devis/<?php echo e($d->id_document); ?>"><?php echo e($d->numero); ?></a></td>
                                <td><?php echo e($d->client); ?></td>
                                <td><?php echo e(\Carbon\Carbon::parse($d->date_emission)->format('d/m/Y')); ?></td>
                                <td><?php echo e($d->jours_depuis_envoi); ?> j</td>
                                <td><?php echo e(\Carbon\Carbon::parse($d->valable_jusqu_au)->format('d/m/Y')); ?></td>
                                <td class="droite"><?php echo number_format((float) ($d->total_ttc), 0, ',', ' ') . ' FCFA'; ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="6" class="vide">Aucun devis à relancer.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.gestion', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/tableau-de-bord.blade.php ENDPATH**/ ?>