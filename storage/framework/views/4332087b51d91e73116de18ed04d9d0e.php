
<style>

/* ==========================================================================
   client.css : mise en forme sobre et soignée de l'espace client
   ========================================================================== */

:root {
    --c-principale: #1f4e8c;
    --c-principale-fonce: #163a69;
    --c-principale-claire: #edf3fc;

    --c-fond: #f6f8fb;
    --c-carte: #ffffff;
    --c-texte: #1e293b;
    --c-discret: #64748b;
    --c-bordure: #e2e8f0;

    --c-succes: #157347;     --c-succes-fond: #e8f6ef;
    --c-erreur: #b42318;     --c-erreur-fond: #fdecea;
    --c-attention: #946200;  --c-attention-fond: #fff6db;
    --c-info: #1d5fa8;       --c-info-fond: #edf3fc;

    --rayon: 8px;
    --police: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
}

*, *::before, *::after { box-sizing: border-box; }

body {
    font-family: var(--police);
    font-size: 14.5px;
    line-height: 1.5;
    color: var(--c-texte);
    background: var(--c-fond);
    margin: 0;
}

a {
    color: var(--c-principale);
    text-decoration: none;
}
a:hover {
    color: var(--c-principale-fonce);
    text-decoration: underline;
}

/* ---------- En-tête ---------- */
.entete {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: .75rem;
    padding: .9rem 1.5rem;
    background: var(--c-carte);
    border-bottom: 1px solid var(--c-bordure);
}

.menu {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: .25rem;
}
.menu a, .menu button {
    margin-left: .85rem;
    font-size: .92rem;
    font-weight: 500;
}

/* ---------- Zone principale ---------- */
.contenu {
    max-width: 980px;
    margin: 1.5rem auto 2.5rem;
    padding: 0 1.25rem;
}

.droite { text-align: right; }

/* ---------- Tableaux ---------- */
.tableau {
    width: 100%;
    border-collapse: collapse;
    background: var(--c-carte);
    border: 1px solid var(--c-bordure);
    border-radius: var(--rayon);
    overflow: hidden;
}
.tableau th {
    background: #f8fafc;
    color: var(--c-discret);
    font-size: .78rem;
    text-transform: uppercase;
    letter-spacing: .04em;
    font-weight: 600;
}
.tableau td, .tableau th {
    border-bottom: 1px solid var(--c-bordure);
    padding: .65rem .8rem;
    text-align: left;
    vertical-align: middle;
}
.tableau tr:last-child td { border-bottom: 0; }
.tableau tbody tr:hover { background: #f9fbfe; }

/* ---------- Formulaires ---------- */
.formulaire label {
    display: block;
    font-weight: 600;
    font-size: .88rem;
    margin: .75rem 0 .25rem;
}
.formulaire input[type=text],
.formulaire input[type=email],
.formulaire input[type=password],
.formulaire input[type=number],
.formulaire input[type=tel],
.formulaire select,
.formulaire textarea {
    font: inherit;
    color: var(--c-texte);
    background: #fff;
    padding: .48rem .7rem;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    max-width: 100%;
}
.formulaire input:focus,
.formulaire select:focus,
.formulaire textarea:focus {
    outline: 2px solid rgba(31, 78, 140, .22);
    outline-offset: 1px;
    border-color: var(--c-principale);
}
.formulaire-en-ligne {
    display: inline-block;
    margin: 0;
}

/* ---------- Boutons & liens d'action ---------- */
.bouton {
    display: inline-block;
    font: inherit;
    font-size: .9rem;
    font-weight: 600;
    background: var(--c-principale);
    color: #fff;
    border: 1px solid var(--c-principale);
    border-radius: 6px;
    padding: .45rem .9rem;
    cursor: pointer;
    line-height: 1.35;
}
.bouton:hover {
    background: var(--c-principale-fonce);
    border-color: var(--c-principale-fonce);
    color: #fff;
    text-decoration: none;
}

.lien {
    background: none;
    border: none;
    padding: 0;
    font: inherit;
    color: var(--c-principale);
    cursor: pointer;
    text-decoration: underline;
}
.lien:hover { color: var(--c-principale-fonce); }

/* ---------- Alertes ---------- */
.alerte {
    padding: .75rem 1rem;
    margin: .75rem 0 1rem;
    border: 1px solid var(--c-bordure);
    border-radius: var(--rayon);
    font-size: .92rem;
}
.alerte-succes {
    background: var(--c-succes-fond);
    color: var(--c-succes);
    border-color: #bfe5cf;
}
.alerte-erreur {
    background: var(--c-erreur-fond);
    color: var(--c-erreur);
    border-color: #f5c2bd;
}
.alerte-info {
    background: var(--c-info-fond);
    color: var(--c-info);
    border-color: #c3d8f3;
}

/* ---------- Grille & cartes ---------- */
.grille {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(225px, 1fr));
    gap: 1.1rem;
}
.carte {
    background: var(--c-carte);
    border: 1px solid var(--c-bordure);
    border-radius: var(--rayon);
    padding: 1rem;
}

/* ---------- Pastilles ---------- */
.pastille {
    display: inline-block;
    padding: .16rem .6rem;
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #dce2ea;
    border-radius: 999px;
    font-size: .8rem;
    font-weight: 600;
    white-space: nowrap;
}

/* ---------- Pagination du catalogue (partials/pagination.blade.php) ---------- */
.pagination {
    display: flex;
    flex-wrap: wrap;
    gap: .35rem;
    align-items: center;
    margin: 1.25rem 0;
}
.pagination a, .pagination span {
    padding: .35rem .7rem;
    border: 1px solid var(--c-bordure);
    border-radius: 6px;
    background: var(--c-carte);
    font-size: .88rem;
}
.pagination a:hover {
    background: var(--c-principale-claire);
    text-decoration: none;
}
.pagination .courante {
    background: var(--c-principale);
    border-color: var(--c-principale);
    color: #fff;
    font-weight: 600;
}
.pagination .desactive, .pagination .points {
    color: var(--c-discret);
    background: transparent;
    border-color: transparent;
}

</style><?php /**PATH D:\ecole\L3\Base de données\groupe04\SQL et BACKEND\laratest\devis_factures\resources\views/partials/style-client.blade.php ENDPATH**/ ?>