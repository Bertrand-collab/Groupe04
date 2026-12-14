<?php $__env->startSection('titre', 'Entreprise'); ?>

<?php $__env->startSection('contenu'); ?>
<h1>Paramètres de l'entreprise émettrice</h1>

<form method="POST" action="/entreprise" enctype="multipart/form-data">
    <?php echo csrf_field(); ?>
    <?php echo method_field('PUT'); ?>

    <h2>Identité</h2>
    <p>
        <label>Raison sociale</label><br>
        <input type="text" name="raison_sociale" size="50" value="<?php echo e(old('raison_sociale', $entreprise->raison_sociale)); ?>">
    </p>
    <p>
        <label>Sigle</label><br>
        <input type="text" name="sigle" value="<?php echo e(old('sigle', $entreprise->sigle)); ?>">
    </p>
    <p>
        <label>Forme juridique</label><br>
        <input type="text" name="forme_juridique" value="<?php echo e(old('forme_juridique', $entreprise->forme_juridique)); ?>">
    </p>
    <p>
        <label>Capital (FCFA)</label><br>
        <input type="number" name="capital" min="0" value="<?php echo e(old('capital', $entreprise->capital)); ?>">
    </p>
    <p>
        <label>Slogan / activité</label><br>
        <input type="text" name="slogan" size="60" value="<?php echo e(old('slogan', $entreprise->slogan)); ?>">
    </p>

    <h2>Adresse et contact</h2>
    <p>
        <label>Quartier</label><br>
        <input type="text" name="quartier" value="<?php echo e(old('quartier', $entreprise->quartier)); ?>">
    </p>
    <p>
        <label>Ville</label><br>
        <input type="text" name="ville" value="<?php echo e(old('ville', $entreprise->ville)); ?>">
    </p>
    <p>
        <label>Boîte postale</label><br>
        <input type="text" name="boite_postale" value="<?php echo e(old('boite_postale', $entreprise->boite_postale)); ?>">
    </p>
    <p>
        <label>E-mail (domaine de test, ex. contact@nst.example)</label><br>
        <input type="text" name="email" size="40" value="<?php echo e(old('email', $entreprise->email)); ?>">
    </p>
    <p>
        <label>Site web</label><br>
        <input type="text" name="site_web" size="40" value="<?php echo e(old('site_web', $entreprise->site_web)); ?>">
    </p>

    <h2>Identifiants fiscaux (suivis de « (fictif) »)</h2>
    <p>
        <label>NIU</label><br>
        <input type="text" name="niu" size="40" value="<?php echo e(old('niu', $entreprise->niu)); ?>">
    </p>
    <p>
        <label>RCCM</label><br>
        <input type="text" name="rccm" size="40" value="<?php echo e(old('rccm', $entreprise->rccm)); ?>">
    </p>

    <h2>Signataire</h2>
    <p>
        <label>Nom</label><br>
        <input type="text" name="signataire_nom" size="40" value="<?php echo e(old('signataire_nom', $entreprise->signataire_nom)); ?>">
    </p>
    <p>
        <label>Qualité</label><br>
        <input type="text" name="signataire_qualite" value="<?php echo e(old('signataire_qualite', $entreprise->signataire_qualite)); ?>">
    </p>

    <h2>Conditions générales</h2>
    <p>
        <label>Validité des devis (jours)</label><br>
        <input type="number" name="validite_devis_jours" min="1" max="365"
               value="<?php echo e(old('validite_devis_jours', $entreprise->validite_devis_jours ?? 30)); ?>">
    </p>
    <p>
        <label>Délais</label><br>
        <input type="text" name="delais" size="80" value="<?php echo e(old('delais', $entreprise->delais)); ?>">
    </p>
    <p>
        <label>Modes de paiement</label><br>
        <input type="text" name="modes_paiement" size="80" value="<?php echo e(old('modes_paiement', $entreprise->modes_paiement)); ?>">
    </p>
    <p>
        <label>Pénalités de retard</label><br>
        <input type="text" name="penalites_retard" size="80" value="<?php echo e(old('penalites_retard', $entreprise->penalites_retard)); ?>">
    </p>

    <h2>Logo, cachet et signature</h2>
    <p>
        <label>Logo (PNG, fond transparent)</label><br>
        <?php if($entreprise->logo_png): ?>
            <img class="apercu-identite" src="<?php echo e(Storage::disk('public')->url($entreprise->logo_png)); ?>" alt="Logo NST SARL"><br>
        <?php endif; ?>
        <input type="file" name="logo_png" accept="image/png">
    </p>
    <p>
        <label>Logo vectoriel (SVG, facultatif)</label><br>
        <input type="file" name="logo_svg" accept=".svg,image/svg+xml">
        <?php if($entreprise->logo_svg): ?>
            <img class="apercu-identite apercu-logo" src="<?php echo e(asset('storage/' . $entreprise->logo_svg)); ?>" alt="Logo vectoriel NST SARL">
            <small>Fichier enregistré : <?php echo e($entreprise->logo_svg); ?></small>
        <?php endif; ?>
    </p>
    <p>
        <label>Cachet (PNG, fond transparent)</label><br>
        <?php if($entreprise->cachet_png): ?>
            <img class="apercu-identite" src="<?php echo e(asset('storage/' . $entreprise->cachet_png)); ?>" alt="Cachet NST SARL"><br>
        <?php endif; ?>
        <input type="file" name="cachet_png" accept="image/png">
    </p>
    <p>
        <label>Signature (PNG, fond transparent)</label><br>
        <?php if($entreprise->signature_png): ?>
            <img class="apercu-identite" src="<?php echo e(asset('storage/' . $entreprise->signature_png)); ?>" alt="Signature"><br>
        <?php endif; ?>
        <input type="file" name="signature_png" accept="image/png">
    </p>

    <button type="submit">Enregistrer</button>
</form>

<h2>Téléphones</h2>
<ul>
    <?php $__empty_1 = true; $__currentLoopData = $telephones; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $telephone): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <li>
            <?php echo e($telephone->numero); ?>

            <form method="POST" action="/telephones/<?php echo e($telephone->id_telephone); ?>" class="en-ligne"
                  onsubmit="return confirm('Supprimer ce numéro ?')">
                <?php echo csrf_field(); ?>
                <?php echo method_field('DELETE'); ?>
                <button type="submit" class="bouton-danger">Supprimer</button>
            </form>
        </li>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <li>Aucun téléphone.</li>
    <?php endif; ?>
</ul>

<form method="POST" action="/entreprise/telephones">
    <?php echo csrf_field(); ?>
    <input type="text" name="numero" placeholder="+237 600 00 00 01">
    <button type="submit">Ajouter le téléphone</button>
</form>

<h2>Comptes de paiement</h2>
<ul>
    <?php $__empty_1 = true; $__currentLoopData = $comptes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $compte): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <li>
            <?php echo e($compte->type_compte === 'BANQUE' ? 'Banque' : 'Mobile Money'); ?> –
            <?php echo e($compte->etablissement); ?> – <?php echo e($compte->numero_compte); ?>

            <form method="POST" action="/comptes/<?php echo e($compte->id_compte); ?>" class="en-ligne"
                  onsubmit="return confirm('Supprimer ce compte ?')">
                <?php echo csrf_field(); ?>
                <?php echo method_field('DELETE'); ?>
                <button type="submit" class="bouton-danger">Supprimer</button>
            </form>
        </li>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <li>Aucun compte.</li>
    <?php endif; ?>
</ul>

<form method="POST" action="/entreprise/comptes">
    <?php echo csrf_field(); ?>
    <select name="type_compte">
        <option value="BANQUE">Banque</option>
        <option value="MOBILE_MONEY">Mobile Money</option>
    </select>
    <input type="text" name="etablissement" placeholder="Banque ou opérateur">
    <input type="text" name="numero_compte" placeholder="RIB ou numéro">
    <button type="submit">Ajouter le compte</button>
</form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.gestion', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/entreprise/modifier.blade.php ENDPATH**/ ?>