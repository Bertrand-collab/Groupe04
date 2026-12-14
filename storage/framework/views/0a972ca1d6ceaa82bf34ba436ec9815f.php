<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title><?php echo e($titre); ?> <?php echo e($numero); ?></title>
<style>
    @page {
        margin: 15mm 14mm 20mm 14mm;
    }
    body {
        font-family: 'DejaVu Sans', sans-serif;
        font-size: 8.5pt;
        color: #1f2937;
        line-height: 1.4;
    }
    table {
        border-collapse: collapse;
        width: 100%;
    }
    td, th {
        vertical-align: top;
    }
    .droite { text-align: right; }
    .centre { text-align: center; }
    .gras { font-weight: bold; }
    .petit { font-size: 7.5pt; }
    .texte-gris { color: #6b7280; }
    .couleur-principale { color: #1e3a5f; }

    /* En-tête */
    .header-table {
        border-bottom: 2px solid #1e3a5f;
        padding-bottom: 10px;
        margin-bottom: 8px;
    }
    .entreprise-nom {
        font-size: 11pt;
        font-weight: bold;
        color: #1e3a5f;
        margin-bottom: 2px;
    }
    .doc-titre {
        font-size: 18pt;
        font-weight: bold;
        color: #1e3a5f;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin: 0 0 4px 0;
        text-align: right;
    }
    .doc-numero {
        display: inline-block;
        background-color: #eef2f6;
        color: #1e3a5f;
        font-weight: bold;
        font-size: 10pt;
        padding: 3px 8px;
        border-radius: 3px;
        margin-bottom: 4px;
    }
    .slogan {
        text-align: center;
        font-size: 7.5pt;
        font-style: italic;
        color: #4b5563;
        margin: 6px 0 12px 0;
    }

    /* Blocs Client & Lieu */
    .cadre-info {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-left: 3.5px solid #1e3a5f;
        padding: 8px 10px;
        border-radius: 2px;
    }
    .cadre-titre {
        font-size: 7.5pt;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #1e3a5f;
        font-weight: bold;
        margin-bottom: 4px;
    }

    /* Tableau des lignes */
    table.lignes {
        margin-top: 14px;
    }
    table.lignes thead {
        display: table-header-group;
    }
    table.lignes th {
        background-color: #1e3a5f;
        color: #ffffff;
        font-weight: bold;
        font-size: 8pt;
        padding: 6px 6px;
        border: 1px solid #1e3a5f;
    }
    table.lignes td {
        padding: 5px 6px;
        border-bottom: 1px solid #e5e7eb;
        border-left: 1px solid #f3f4f6;
        border-right: 1px solid #f3f4f6;
    }
    table.lignes tr {
        page-break-inside: avoid;
    }
    tr.section td {
        background-color: #eef2f6;
        color: #1e3a5f;
        font-weight: bold;
        padding: 6px 6px;
        border-top: 1px solid #cbd5e1;
        border-bottom: 1px solid #cbd5e1;
    }
    tr.soustotal td {
        background-color: #f8fafc;
        font-weight: bold;
        color: #374151;
        text-align: right;
        border-top: 1px solid #cbd5e1;
        border-bottom: 1.5px solid #94a3b8;
    }

    /* Bloc de fin & Totaux */
    .bloc-fin {
        page-break-inside: avoid;
        margin-top: 14px;
    }
    .lettres-box {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        padding: 8px 10px;
        border-radius: 3px;
    }
    table.totaux td {
        padding: 4px 8px;
        border-bottom: 1px solid #f1f5f9;
    }
    table.totaux tr.ttc td {
        background-color: #1e3a5f;
        color: #ffffff;
        font-weight: bold;
        font-size: 10pt;
        padding: 7px 8px;
        border: none;
    }

    /* Conditions & Signature */
    .conditions-box {
        margin-top: 14px;
        padding-top: 10px;
        border-top: 1px solid #e2e8f0;
    }
    .section-label {
        font-weight: bold;
        color: #1e3a5f;
        font-size: 8pt;
        margin-bottom: 2px;
        display: block;
    }
    .qr-box {
        margin-top: 10px;
        padding-top: 6px;
        border-top: 1px dashed #cbd5e1;
        display: inline-block;
    }

    /* Pied de page */
    .pied {
        position: fixed;
        bottom: -13mm;
        left: 0;
        right: 0;
        font-size: 7pt;
        color: #6b7280;
        text-align: center;
        border-top: 1px solid #cbd5e1;
        padding-top: 4px;
    }
</style>
</head>
<body>

<div class="pied">
    Document généré dans le cadre d’un projet pédagogique ENSPY – sans valeur commerciale ni fiscale
</div>

<!-- EN-TÊTE -->
<table class="header-table">
    <tr>
        <td style="width:20%; vertical-align: middle;">
            <?php if($logo): ?>
                <img src="<?php echo e($logo); ?>" style="max-width:110px; max-height:75px;">
            <?php endif; ?>
        </td>
        <td style="width:44%; padding-left: 6px;" class="petit">
            <div class="entreprise-nom"><?php echo e($entreprise->raison_sociale); ?></div>
            <span class="texte-gris"><?php echo e($entreprise->forme_juridique); ?> au capital de <?php echo e($capital); ?> FCFA</span><br>
            <?php echo e($adresseEntreprise); ?><br>
            <strong>Tél. :</strong> <?php echo e($telephones); ?><br>
            <?php if($entreprise->email): ?>
                <strong>E-mail :</strong> <?php echo e($entreprise->email); ?><br>
            <?php endif; ?>
            <strong>NIU :</strong> <?php echo e($entreprise->niu); ?> &nbsp;|&nbsp; <strong>RCCM :</strong> <?php echo e($entreprise->rccm); ?>

        </td>
        <td style="width:36%" class="droite">
            <div class="doc-titre"><?php echo e($titre); ?></div>
            <div class="doc-numero">N° <?php echo e($numero); ?></div><br>
            <span class="petit">
                <strong>Date :</strong> <?php echo e($dateDocument); ?><br>
                <?php if($libelleEcheance): ?>
                    <strong><?php echo e($libelleEcheance); ?> :</strong> <?php echo e($valeurEcheance); ?><br>
                <?php endif; ?>
                <?php if($reference): ?>
                    <span class="texte-gris"><?php echo e($reference); ?></span><br>
                <?php endif; ?>
            </span>
        </td>
    </tr>
</table>

<?php if($entreprise->slogan): ?>
    <div class="slogan">« <?php echo e($entreprise->slogan); ?> »</div>
<?php endif; ?>

<!-- BLOCS CLIENT & LIEU -->
<table style="margin-top: 8px;">
    <tr>
        <td style="width:49%; padding-right:8px;">
            <div class="cadre-info">
                <div class="cadre-titre"><?php echo e($libelleClient); ?></div>
                <span class="gras" style="font-size: 9.5pt;"><?php echo e($client->nom); ?></span>
                <span class="petit texte-gris">(<?php echo e($client->code_client); ?>)</span><br>
                <?php echo e($adresseFacturation); ?><br>
                <?php if($client->type_client === 'MORALE'): ?>
                    <span class="petit"><strong>NIU :</strong> <?php echo e($client->niu); ?></span><br>
                <?php endif; ?>
                <?php if($client->telephone): ?>
                    <span class="petit"><strong>Tél. :</strong> <?php echo e($client->telephone); ?></span>
                <?php endif; ?>
            </div>
        </td>
        <td style="width:49%; padding-left:8px;">
            <div class="cadre-info">
                <div class="cadre-titre">Lieu d’exécution</div>
                <?php if($adresseExecution): ?>
                    <?php echo e($adresseExecution); ?>

                <?php else: ?>
                    <span class="texte-gris">Identique à l’adresse du client</span>
                <?php endif; ?>
                <?php if($motifAvoir): ?>
                    <br><span class="petit"><strong>Motif :</strong> <?php echo e($motifAvoir); ?></span>
                <?php endif; ?>
            </div>
        </td>
    </tr>
</table>

<!-- TABLEAU DES LIGNES -->
<table class="lignes">
    <thead>
        <tr>
            <th style="width:6%" class="centre">N°</th>
            <th style="width:42%; text-align:left;">Désignation</th>
            <th style="width:8%" class="centre">Unité</th>
            <th style="width:10%" class="droite">Qté</th>
            <th style="width:16%" class="droite">P.U. HT</th>
            <th style="width:18%" class="droite">Montant HT</th>
        </tr>
    </thead>
    <tbody>
        <?php $__currentLoopData = $sections; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $section): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <tr class="section">
                <td colspan="6"><?php echo e($section['numeral']); ?> – <?php echo e($section['titre']); ?></td>
            </tr>
            <?php $__currentLoopData = $section['lignes']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ligne): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td class="centre texte-gris"><?php echo e($ligne['n']); ?></td>
                    <td><?php echo e($ligne['designation']); ?></td>
                    <td class="centre"><?php echo e($ligne['unite']); ?></td>
                    <td class="droite"><?php echo e($ligne['quantite']); ?></td>
                    <td class="droite"><?php echo e($ligne['pu']); ?></td>
                    <td class="droite gras"><?php echo e($ligne['montant']); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <tr class="soustotal">
                <td colspan="5">Sous-total <?php echo e($section['numeral']); ?></td>
                <td><?php echo e($section['sousTotal']); ?></td>
            </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </tbody>
</table>

<!-- BLOC DE FIN -->
<div class="bloc-fin">
    <table>
        <tr>
            <td style="width:52%; padding-right:14px;">
                <div class="lettres-box">
                    <span class="section-label"><?php echo e($phraseLettres); ?> :</span>
                    <em style="color: #111827;"><?php echo e($enLettres); ?></em>
                </div>
            </td>
            <td style="width:48%">
                <table class="totaux">
                    <tr>
                        <td class="texte-gris">Total HT brut</td>
                        <td class="droite gras"><?php echo e($totaux['brut']); ?></td>
                    </tr>
                    <tr>
                        <td class="texte-gris"><?php echo e($totaux['libelleRemise']); ?></td>
                        <td class="droite"><?php echo e($totaux['remise']); ?></td>
                    </tr>
                    <tr>
                        <td class="gras">Net HT</td>
                        <td class="droite gras"><?php echo e($totaux['net']); ?></td>
                    </tr>
                    <tr>
                        <td class="texte-gris"><?php echo e($totaux['libelleTva']); ?></td>
                        <td class="droite"><?php echo e($totaux['tva']); ?></td>
                    </tr>
                    <tr class="ttc">
                        <td>TOTAL TTC (FCFA)</td>
                        <td class="droite"><?php echo e($totaux['ttc']); ?></td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- CONDITIONS & SIGNATURE -->
    <table class="conditions-box">
        <tr>
            <td style="width:58%; padding-right:14px;" class="petit">
                <span class="section-label">Conditions de règlement</span>
                <div class="texte-gris" style="margin-bottom: 8px;">
                    <?php $__currentLoopData = $conditions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $condition): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        • <?php echo e($condition); ?><br>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>

                <span class="section-label">Coordonnées bancaires / paiement</span>
                <div class="texte-gris">
                    <?php $__currentLoopData = $comptes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $compte): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php echo e($compte); ?><br>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </td>
            <td style="width:42%" class="centre">
                <span class="petit texte-gris">Fait à <?php echo e($entreprise->ville); ?>, le <?php echo e($dateDocument); ?></span><br>
                
                <div style="min-height: 65px; margin: 6px 0;">
                    <?php if($cachet): ?>
                        <img src="<?php echo e($cachet); ?>" style="max-height:75px; max-width:125px; vertical-align: middle;">
                    <?php endif; ?>
                    <?php if($signature): ?>
                        <img src="<?php echo e($signature); ?>" style="max-height:55px; max-width:105px; vertical-align: middle;">
                    <?php endif; ?>
                </div>

                <span class="gras couleur-principale"><?php echo e($entreprise->signataire_nom); ?></span><br>
                <span class="petit texte-gris"><?php echo e($entreprise->signataire_qualite); ?></span>

                <?php if(!empty($qrcode)): ?>
                    <br>
                    <div class="qr-box">
                        <img src="<?php echo e($qrcode); ?>" style="width:65px; height:65px;"><br>
                        <span style="font-size: 6.5pt; color: #6b7280;">SHA-256 : <?php echo e($empreinte); ?>…</span>
                    </div>
                <?php endif; ?>
            </td>
        </tr>
    </table>
</div>

</body>
</html><?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/pdf/document.blade.php ENDPATH**/ ?>