
<style>

/* ==========================================================================
   gestion.css : mise en forme de l'application de gestion (personnel)
   --------------------------------------------------------------------------
   Pour changer l'allure de TOUT le site : modifier les « variables » juste
   en dessous (couleurs, arrondis, ombres). Rien d'autre n'est à toucher.
   ========================================================================== */

:root {
    /* Couleurs principales */
    --c-principale: #1f4e8c;          /* boutons, liens, élément actif */
    --c-principale-fonce: #163a69;    /* survol des boutons */
    --c-principale-claire: #e8f0fb;   /* fonds légers */
    --c-menu: #14263f;                /* fond du menu latéral */
    --c-menu-texte: #c5d1e3;
    --c-menu-actif: rgba(255, 255, 255, .12);

    /* Neutres */
    --c-fond: #f3f5f9;
    --c-carte: #ffffff;
    --c-texte: #1c2734;
    --c-discret: #667085;
    --c-bordure: #dde2ea;
    --c-ligne-paire: #f8fafc;

    /* États */
    --c-succes: #1a7f4b;   --c-succes-fond: #e7f6ee;
    --c-erreur: #b42318;   --c-erreur-fond: #fdecea;
    --c-attention: #9a6700; --c-attention-fond: #fff4d6;
    --c-info: #1d5fa8;     --c-info-fond: #e8f0fb;

    /* Formes */
    --rayon: 8px;
    --ombre: 0 1px 2px rgba(16, 24, 40, .06), 0 1px 3px rgba(16, 24, 40, .08);
    --largeur-menu: 240px;
    --police: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
}

/* ---------- Base ---------- */
* { box-sizing: border-box; }
body.gestion, body.page-connexion {
    margin: 0;
    font-family: var(--police);
    font-size: 15px;
    line-height: 1.5;
    color: var(--c-texte);
    background: var(--c-fond);
}
a { color: var(--c-principale); text-decoration: none; }
a:hover { text-decoration: underline; }
h1 { font-size: 1.6rem; margin: 0 0 1rem; line-height: 1.25; }
h2 { font-size: 1.2rem; margin: 2rem 0 .75rem; }
h3 { font-size: 1.05rem; margin: 1.5rem 0 .5rem; }
p  { margin: .5rem 0 .9rem; }
hr { border: 0; border-top: 1px solid var(--c-bordure); margin: 1.5rem 0; }
small, .petit { font-size: .85em; color: var(--c-discret); }
.droite { text-align: right; }
.centre { text-align: center; }
.gras   { font-weight: 600; }

/* ---------- Structure : menu latéral + zone principale ---------- */
.cadre-app { display: flex; min-height: 100vh; }

.barre-laterale {
    width: var(--largeur-menu);
    flex: 0 0 var(--largeur-menu);
    background: var(--c-menu);
    color: var(--c-menu-texte);
    padding: 1.25rem .75rem;
    position: sticky; top: 0; height: 100vh; overflow-y: auto;
}
.marque-gestion {
    display: block; color: #fff; font-weight: 700; font-size: 1.15rem;
    padding: .25rem .75rem 1.25rem; letter-spacing: .02em;
}
.marque-gestion small { display: block; color: var(--c-menu-texte); font-weight: 400; font-size: .75rem; letter-spacing: 0; }
.marque-gestion:hover { text-decoration: none; }
.groupe-menu {
    text-transform: uppercase; font-size: .68rem; letter-spacing: .08em;
    color: #8196b3; padding: 1.1rem .75rem .35rem;
}
.barre-laterale a.lien-menu {
    display: block; color: var(--c-menu-texte);
    padding: .5rem .75rem; border-radius: 6px; margin-bottom: 2px;
}
.barre-laterale a.lien-menu:hover { background: var(--c-menu-actif); color: #fff; text-decoration: none; }
.barre-laterale a.lien-menu.actif { background: var(--c-menu-actif); color: #fff; font-weight: 600; box-shadow: inset 3px 0 0 #6fa8ff; }

.zone-principale { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.barre-haute {
    display: flex; align-items: center; gap: 1rem;
    background: var(--c-carte); border-bottom: 1px solid var(--c-bordure);
    padding: .7rem 1.5rem; position: sticky; top: 0; z-index: 5;
}
.titre-page { font-weight: 600; color: var(--c-discret); }
.utilisateur { margin-left: auto; display: flex; align-items: center; gap: .75rem; }
.utilisateur form { margin: 0; }
.contenu { padding: 1.75rem 1.5rem 3rem; max-width: 1200px; width: 100%; }

/* Bouton « burger » : visible seulement sur petit écran (menu ouvert par une case cachée, sans JavaScript) */
.menu-bascule { display: none; }
.burger { display: none; cursor: pointer; font-size: 1.4rem; line-height: 1; }

/* ---------- Messages ---------- */
.alerte { padding: .75rem 1rem; border-radius: var(--rayon); border: 1px solid transparent; margin: 0 0 1rem; }
.alerte ul { margin: 0; padding-left: 1.1rem; }
.alerte-succes { background: var(--c-succes-fond); color: var(--c-succes); border-color: #bfe5cf; }
.alerte-erreur { background: var(--c-erreur-fond); color: var(--c-erreur); border-color: #f5c2bd; }
.alerte-info   { background: var(--c-info-fond);   color: var(--c-info);   border-color: #c3d8f3; }
/* Anciens messages écrits avec style="color:red/green" : on les harmonise sans toucher aux vues */
[style*="color:red"], [style*="color: red"]     { color: var(--c-erreur) !important; }
[style*="color:green"], [style*="color: green"] { color: var(--c-succes) !important; }

/* ---------- Tableaux ---------- */
.table-defilante { overflow-x: auto; background: var(--c-carte); border: 1px solid var(--c-bordure);
                   border-radius: var(--rayon); box-shadow: var(--ombre); margin: .5rem 0 1.25rem; }
table { border-collapse: collapse; width: 100%; }
.table-defilante table { margin: 0; }
th, td { padding: .6rem .85rem; text-align: left; vertical-align: middle; border-bottom: 1px solid var(--c-bordure); }
th { background: #f0f3f8; font-size: .8rem; text-transform: uppercase; letter-spacing: .04em; color: var(--c-discret); white-space: nowrap; }
tbody tr:nth-child(even) { background: var(--c-ligne-paire); }
tbody tr:hover { background: var(--c-principale-claire); }
tr:last-child > td { border-bottom: 0; }
td form, td a { margin-right: .35rem; }
tfoot td, tfoot th { background: #f0f3f8; font-weight: 600; }

/* ---------- Formulaires ---------- */
label { display: inline-block; font-weight: 600; font-size: .9rem; margin-bottom: .25rem; }
input[type=text], input[type=password], input[type=email], input[type=number], input[type=date],
input[type=search], input[type=tel], select, textarea {
    font: inherit; color: inherit; background: #fff;
    padding: .5rem .65rem; border: 1px solid #c4ccd8; border-radius: 6px;
}
textarea { min-height: 6rem; }
input:focus, select:focus, textarea:focus, button:focus-visible, a:focus-visible {
    outline: 3px solid rgba(31, 78, 140, .25); outline-offset: 1px; border-color: var(--c-principale);
}
/* Champs empilés (modèle <p><label>…</label><br><input></p>) : pleine largeur raisonnable */
form p input:not([type=checkbox]):not([type=radio]):not([type=file]), form p select, form p textarea {
    width: 100%; max-width: 34rem;
}
form p { margin: 0 0 1rem; }
input[type=checkbox], input[type=radio] { accent-color: var(--c-principale); }
.en-ligne, form[style*="display:inline"], form[style*="display: inline"] { display: inline-block !important; margin: 0; }

/* ---------- Boutons ---------- */
button, .bouton, input[type=submit] {
    font: inherit; font-weight: 600; cursor: pointer;
    background: var(--c-principale); color: #fff;
    border: 1px solid var(--c-principale); border-radius: 6px;
    padding: .45rem .95rem; display: inline-block; line-height: 1.4;
}
button:hover, .bouton:hover, input[type=submit]:hover { background: var(--c-principale-fonce); text-decoration: none; color: #fff; }
.bouton-secondaire { background: #fff; color: var(--c-principale); }
.bouton-secondaire:hover { background: var(--c-principale-claire); color: var(--c-principale-fonce); }
/* Bouton « dangereux » (suppression) : rouge sobre */
.bouton-danger { background: #fff; color: var(--c-erreur); border-color: #e4b4af; }
.bouton-danger:hover { background: var(--c-erreur-fond); color: var(--c-erreur); }
/* Filet de sécurité : tout bouton d'un formulaire DELETE est aussi rouge, même sans la classe (navigateurs récents) */
form:has(input[name=_method][value=DELETE]) button { background: #fff; color: var(--c-erreur); border-color: #e4b4af; }
form:has(input[name=_method][value=DELETE]) button:hover { background: var(--c-erreur-fond); color: var(--c-erreur); }
td button, td .bouton { padding: .25rem .6rem; font-size: .85rem; }
/* Liens d'action en haut de page, ex. « + Nouveau client » */
.barre-actions { display: flex; flex-wrap: wrap; gap: .6rem; align-items: center; margin: 0 0 1rem; }
.lien-retour { display: inline-block; margin-bottom: .6rem; color: var(--c-discret); font-size: .9rem; }

/* ---------- Pastilles de statut ---------- */
.pastille { display: inline-block; padding: .12rem .65rem; border-radius: 999px; font-size: .78rem; font-weight: 600;
            background: #eef0f4; color: #475467; white-space: nowrap; }
.statut-brouillon            { background: #eef0f4; color: #475467; }
.statut-envoye, .statut-emise { background: var(--c-info-fond); color: var(--c-info); }
.statut-accepte, .statut-payee { background: var(--c-succes-fond); color: var(--c-succes); }
.statut-refuse, .statut-annulee-par-avoir, .statut-annulee { background: var(--c-erreur-fond); color: var(--c-erreur); }
.statut-expire, .statut-partiellement-payee { background: var(--c-attention-fond); color: var(--c-attention); }
.statut-a-preparer { background: var(--c-info-fond); color: var(--c-info); }
.statut-en-preparation { background: var(--c-attention-fond); color: var(--c-attention); }
.statut-expediee { background: #ece8fb; color: #5b3fc4; }
.statut-livree { background: var(--c-succes-fond); color: var(--c-succes); }

/* ---------- Cartes et tableau de bord ---------- */
.carte { background: var(--c-carte); border: 1px solid var(--c-bordure); border-radius: var(--rayon);
         box-shadow: var(--ombre); padding: 1.1rem 1.25rem; margin-bottom: 1.25rem; }
.carte > h2:first-child { margin-top: 0; }
.grille-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
.stat { background: var(--c-carte); border: 1px solid var(--c-bordure); border-radius: var(--rayon); box-shadow: var(--ombre);
        padding: 1rem 1.15rem; border-top: 4px solid var(--c-principale); }
.stat .stat-valeur { font-size: 1.55rem; font-weight: 700; line-height: 1.2; }
.stat .stat-etiquette { color: var(--c-discret); font-size: .85rem; }
.stat.alerte-stat { border-top-color: var(--c-erreur); }
.stat.attention-stat { border-top-color: var(--c-attention); }
.grille-deux { display: grid; grid-template-columns: repeat(auto-fit, minmax(380px, 1fr)); gap: 1.25rem; align-items: start; }
.barres { width: 100%; }
.barres td { border: 0; padding: .3rem .5rem; background: transparent !important; }
.barre-fond { background: #e8edf4; border-radius: 4px; height: 14px; overflow: hidden; }
.barre-valeur { background: linear-gradient(90deg, #3f78c4, var(--c-principale)); height: 100%; border-radius: 4px; }
.vide { color: var(--c-discret); font-style: italic; }

/* ---------- Page de connexion ---------- */
body.page-connexion { display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 1.5rem;
                      background: linear-gradient(135deg, #14263f, #1f4e8c); }
.carte-connexion { background: #fff; border-radius: 12px; padding: 2rem 2rem 1.5rem; width: 100%; max-width: 380px;
                   box-shadow: 0 10px 30px rgba(0, 0, 0, .25); }
.carte-connexion h1 { text-align: center; font-size: 1.4rem; }
.carte-connexion .marque { text-align: center; color: var(--c-discret); margin-bottom: 1rem; }
.carte-connexion input[type=text], .carte-connexion input[type=password] { width: 100%; margin-bottom: .9rem; }
.carte-connexion button { width: 100%; padding: .6rem; }
.carte-connexion .pied { text-align: center; margin-top: 1.25rem; font-size: .75rem; color: var(--c-discret); }

/* ---------- Écrans étroits ---------- */
@media (max-width: 860px) {
    .barre-laterale { position: fixed; z-index: 20; left: 0; top: 0; transform: translateX(-100%); transition: transform .2s; }
    .menu-bascule:checked ~ .cadre-app .barre-laterale { transform: none; box-shadow: 0 0 30px rgba(0, 0, 0, .4); }
    .burger { display: inline-block; }
    .contenu { padding: 1.25rem 1rem 3rem; }
    .grille-deux { grid-template-columns: 1fr; }
    .titre-page, .utilisateur > span { display: none; }      /* barre du haut : on garde le ☰ et « Se déconnecter » */
    .utilisateur button { white-space: nowrap; }
    td:first-child, td:first-child a { white-space: nowrap; } /* un numéro de document ne se coupe pas en deux */
}

/* ---------- Impression : on ne garde que le contenu ---------- */
@media print {
    .barre-laterale, .barre-haute, .burger { display: none !important; }
    body.gestion { background: #fff; }
    .contenu { padding: 0; max-width: none; }
}

/* ---------- Pagination (partials/pagination.blade.php) ---------- */
.pagination { display: flex; flex-wrap: wrap; gap: .35rem; align-items: center; margin: 1rem 0; }
.pagination a, .pagination span { padding: .35rem .7rem; border: 1px solid var(--c-bordure); border-radius: 6px; background: var(--c-carte); font-size: .9rem; }
.pagination a:hover { background: var(--c-principale-claire); text-decoration: none; }
.pagination .courante { background: var(--c-principale); border-color: var(--c-principale); color: #fff; font-weight: 600; }
.pagination .desactive, .pagination .points { color: var(--c-discret); background: transparent; border-color: transparent; }

/* Texte d'avertissement écrit en orange dans d'anciennes vues */
[style*="color:orange"], [style*="color: orange"] { color: var(--c-attention) !important; }

/* Complément visuel pour le catalogue, les formulaires et les paramètres NST SARL.
   À ajouter à la fin de public/css/gestion.css. */
.titre-section { display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap; margin-bottom:1rem; }
.titre-section h1 { margin-bottom:.25rem; }
.texte-secondaire { color:var(--c-discret); font-size:.9rem; }
.formulaire-carte { max-width:900px; }
.grille-formulaire { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:1rem 1.25rem; }
.champ-formulaire { min-width:0; display:flex; flex-direction:column; gap:.4rem; }
.champ-formulaire label { font-weight:600; font-size:.9rem; }
.champ-formulaire input:not([type=checkbox]):not([type=file]),
.champ-formulaire select { width:100%; min-height:42px; }
.champ-formulaire small { line-height:1.45; }
.champ-large { grid-column:1/-1; }
.case-formulaire { display:flex!important; flex-direction:row; align-items:center; gap:.55rem; }
.case-formulaire input { width:auto; }
.barre-actions { display:flex; align-items:center; gap:.65rem; flex-wrap:wrap; margin-top:1.25rem; }
.bouton-secondaire { display:inline-flex; align-items:center; justify-content:center; padding:.58rem .9rem; border:1px solid var(--c-bordure); border-radius:7px; background:#fff; color:var(--c-texte); font-weight:600; cursor:pointer; }
.bouton-secondaire:hover { background:var(--c-principale-claire); text-decoration:none; }
.actions-tableau { white-space:nowrap; }
.actions-tableau form { display:inline; margin-left:.5rem; }
.lien-danger,.lien-action { border:0; background:none; padding:0; color:var(--c-erreur); font:inherit; cursor:pointer; }
.lien-action { color:var(--c-succes); }
.lien-danger:hover,.lien-action:hover { text-decoration:underline; }
.table-catalogue td { vertical-align:middle; }
.photo-article { width:64px; height:56px; object-fit:cover; border-radius:8px; border:1px solid var(--c-bordure); background:#f8fafc; display:block; }
.photo-article-vide { display:flex; align-items:center; justify-content:center; color:var(--c-discret); }
.designation-article { min-width:180px; font-weight:600; }
.montant-tableau { white-space:nowrap; font-weight:600; font-variant-numeric:tabular-nums; }
.apercu-photo-formulaire { margin:.35rem 0; }
.apercu-photo-formulaire img { width:150px; height:120px; object-fit:contain; border:1px solid var(--c-bordure); border-radius:8px; padding:.35rem; background:#fff; }
.apercu-identite { display:block; max-width:220px; max-height:130px; object-fit:contain; margin:.5rem 0; padding:.5rem; border:1px solid var(--c-bordure); border-radius:8px; background:#fff; }
.apercu-logo { max-width:260px; }
@media(max-width:700px) { .grille-formulaire { grid-template-columns:1fr; } .champ-large { grid-column:auto; } .titre-section { align-items:flex-start; } }


</style>
<?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/partials/style-gestion.blade.php ENDPATH**/ ?>