#!/usr/bin/env node
/**
 * Veille sur wam-custom-plugin (Ophelie) : lit le code, fige un instantane date, le compare a une reference.
 * Lecture seule : ne modifie JAMAIS le plugin. Aucune dependance, aucune base de donnees, aucun reseau.
 *
 *   node plugin-watch.mjs snapshot [--dir <dossier>] [--label <nom>]   figer l'etat du plugin
 *   node plugin-watch.mjs check    [--dir <dossier>]                   figer puis comparer a la reference (code 1 si ecart)
 *   node plugin-watch.mjs diff <A> <B>                                 comparer deux instantanes (chemin, "reference" ou "latest")
 *   node plugin-watch.mjs bless [<instantane>]                         faire du dernier instantane (ou du chemin donne) la reference
 *   node plugin-watch.mjs summary                                      resume de la reference
 *
 * Donnees : <racine du projet>/.plugin-watch/ (non versionne), ou PLUGIN_WATCH_DIR.
 *   reference.json, latest.json, runs/<date>-<label>/snapshot.json, history/ (anciennes references), reports/, runs.jsonl
 */
import { readFileSync, writeFileSync, mkdirSync, readdirSync, statSync, existsSync, copyFileSync, appendFileSync } from 'node:fs';
import { createHash } from 'node:crypto';
import { join, relative, resolve, dirname, sep } from 'node:path';
import { fileURLToPath } from 'node:url';

const ICI = dirname(fileURLToPath(import.meta.url));
const RACINE = resolve(ICI, '..', '..', '..');
const DATA = process.env.PLUGIN_WATCH_DIR ? resolve(process.env.PLUGIN_WATCH_DIR) : join(RACINE, '.plugin-watch');
const PLUGIN_PAR_DEFAUT = join(RACINE, 'wp-content', 'plugins', 'wam-custom-plugin');
const IGNORES = new Set(['vendor', 'font', 'node_modules', '.git']);
const HOTES_IGNORES = /(^|\.)(wamdancestudio\.fr|w3\.org|wordpress\.org|schema\.org|example\.(com|org)|localhost|php\.net|gnu\.org|github\.com|googleapis\.com\/css)$/i;

// ── Extraction ────────────────────────────────────────────────────────────────

/** categorie -> [ expression, groupe capture ] */
const MOTIFS = {
  options:     [/\b(?:get|update|add|delete)_option\(\s*['"]([A-Za-z0-9_\-\/]+)['"]/g],
  hooks:       [/\badd_(?:action|filter)\(\s*['"]([^'"]+)['"]/g],
  declenche:   [/\b(?:do_action|apply_filters)\(\s*['"]((?:coulisses|wam)[^'"]*)['"]/g],
  metas:       [/\b(?:get|update|delete|add)_(?:post|user|term)_meta\(\s*[^,()]+,\s*['"]([^'"]+)['"]/g,
                /->(?:get_meta|update_meta_data|delete_meta_data|add_meta_data)\(\s*['"]([^'"]+)['"]/g],
  cron:        [/wp_next_scheduled\(\s*['"]([^'"]+)['"]/g, /wp_schedule_single_event\(\s*[^,]+,\s*['"]([^'"]+)['"]/g],
  shortcodes:  [/\badd_shortcode\(\s*['"]([^'"]+)['"]/g],
  routes:      [/\badd_rewrite_endpoint\(\s*['"]([^'"]+)['"]/g, /\badd_rewrite_rule\(\s*['"]([^'"]+)['"]/g,
                /\bregister_rest_route\(\s*['"]([^'"]+)['"]\s*,\s*['"]([^'"]+)['"]/g],
  contenus:    [/\bregister_(?:post_type|taxonomy)\(\s*['"]([^'"]+)['"]/g],
  constantes:  [/^\s*const\s+([A-Z][A-Z0-9_]+)\s*=/gm, /\bdefine\(\s*['"]([A-Z][A-Z0-9_]+)['"]/g],
  fonctions:   [/^\s*function\s+([A-Za-z_][A-Za-z0-9_]*)\s*\(/gm],
  tables:      [/\$wpdb->prefix\s*\.\s*['"]([a-z0-9_]+)['"]/g],
};

function sha(buf) { return createHash('sha256').update(buf).digest('hex'); }

function parcourir(dossier, base = dossier, out = []) {
  for (const nom of readdirSync(dossier).sort()) {
    if (IGNORES.has(nom)) continue;
    const chemin = join(dossier, nom);
    if (statSync(chemin).isDirectory()) parcourir(chemin, base, out);
    else out.push(relative(base, chemin).split(sep).join('/'));
  }
  return out;
}

function ajouter(ens, categorie, nom, fichier) {
  ((ens[categorie] ??= {})[nom] ??= new Set()).add(fichier);
}

export function instantane(dossier, label = '') {
  if (!existsSync(join(dossier, 'wam-custom-plugin.php'))) throw new Error(`Pas de wam-custom-plugin.php dans ${dossier}`);
  const fichiers = {};
  const ens = {};
  const principal = readFileSync(join(dossier, 'wam-custom-plugin.php'), 'utf8');

  for (const f of parcourir(dossier)) {
    const buf = readFileSync(join(dossier, f));
    const texte = buf.toString('utf8');
    fichiers[f] = { sha: sha(buf), lignes: texte.split('\n').length };
    if (!f.endsWith('.php')) continue;

    for (const [cat, motifs] of Object.entries(MOTIFS)) {
      for (const re of motifs) {
        for (const m of texte.matchAll(re)) {
          const nom = m[2] ? `${m[1]}${m[2]}` : m[1];
          if (cat === 'options' && nom.endsWith('_')) continue; // nom construit dynamiquement : prefixe seul, sans valeur
          ajouter(ens, cat, nom, f);
        }
      }
    }
    for (const m of texte.matchAll(/\bwp_ajax_(nopriv_)?([A-Za-z0-9_]+)/g)) ajouter(ens, 'ajax', m[2], f);
    if (f === 'admin/fonctionnalites.php') {
      for (const m of texte.matchAll(/'key'\s*=>\s*'([^']+)'/g)) ajouter(ens, 'interrupteurs', m[1], f);
    }
    for (const m of texte.matchAll(/https?:\/\/([a-z0-9][a-z0-9.\-]*\.[a-z]{2,})/gi)) {
      if (!HOTES_IGNORES.test(m[1])) ajouter(ens, 'domaines_externes', m[1].toLowerCase(), f);
    }
  }

  const sets = {};
  for (const [cat, noms] of Object.entries(ens)) {
    sets[cat] = Object.fromEntries(Object.keys(noms).sort().map((n) => [n, [...noms[n]].sort()]));
  }
  return {
    meta: {
      pris_le: new Date().toISOString(),
      label,
      dossier: dossier,
      version: (principal.match(/^\s*\*\s*Version:\s*(\S+)/m) || [])[1] || '?',
      version_constante: (principal.match(/COULISSES_VERSION['"]?\s*,?\s*=?\s*['"]([\d.]+)['"]/) || [])[1] || '?',
      fichiers: Object.keys(fichiers).length,
    },
    fichiers,
    ensembles: sets,
  };
}

// ── Comparaison ───────────────────────────────────────────────────────────────

export function comparer(a, b) {
  const rapport = { de: a.meta.version, vers: b.meta.version, categories: {}, fichiers: { ajoutes: [], retires: [], modifies: [] } };
  const fa = a.fichiers, fb = b.fichiers;
  for (const f of Object.keys(fb)) if (!fa[f]) rapport.fichiers.ajoutes.push(f);
  for (const f of Object.keys(fa)) {
    if (!fb[f]) rapport.fichiers.retires.push(f);
    else if (fa[f].sha !== fb[f].sha) rapport.fichiers.modifies.push({ f, delta: fb[f].lignes - fa[f].lignes });
  }
  const cats = new Set([...Object.keys(a.ensembles), ...Object.keys(b.ensembles)]);
  for (const c of cats) {
    const ea = a.ensembles[c] || {}, eb = b.ensembles[c] || {};
    const ajoutes = Object.keys(eb).filter((n) => !(n in ea));
    const retires = Object.keys(ea).filter((n) => !(n in eb));
    if (ajoutes.length || retires.length) rapport.categories[c] = { ajoutes: ajoutes.map((n) => [n, eb[n]]), retires: retires.map((n) => [n, ea[n]]) };
  }
  rapport.identique = !rapport.fichiers.ajoutes.length && !rapport.fichiers.retires.length && !rapport.fichiers.modifies.length;
  rapport.sansEcartDeSurface = Object.keys(rapport.categories).length === 0;
  return rapport;
}

const TITRES = {
  options: 'Options (wp_options)', hooks: 'Hooks branches', declenche: 'Hooks declenches par le plugin', metas: 'Metas',
  cron: 'Taches planifiees', shortcodes: 'Shortcodes', routes: 'Routes, endpoints, REST', contenus: 'Types de contenu et taxonomies',
  constantes: 'Constantes', fonctions: 'Fonctions', tables: 'Tables', ajax: 'Actions AJAX', interrupteurs: 'Interrupteurs (Fonctionnalites)',
  domaines_externes: 'Domaines externes contactes',
};
// Ce qui merite une alerte (le reste, comme les fonctions, est du bruit de refonte)
const SENSIBLES = new Set(['options', 'metas', 'cron', 'routes', 'contenus', 'tables', 'ajax', 'interrupteurs', 'domaines_externes', 'shortcodes']);

export function rediger(r) {
  const L = [`# Veille wam-custom-plugin : ${r.de} vers ${r.vers}`, ''];
  if (r.identique) { L.push('Aucun ecart : le code est identique a la reference.', ''); return L.join('\n'); }
  const nb = (x) => x.length;
  L.push(`Fichiers : ${nb(r.fichiers.ajoutes)} ajoutes, ${nb(r.fichiers.retires)} retires, ${nb(r.fichiers.modifies)} modifies.`, '');
  const cats = Object.entries(r.categories).sort(([a], [b]) => Number(SENSIBLES.has(b)) - Number(SENSIBLES.has(a)));
  for (const [c, { ajoutes, retires }] of cats) {
    L.push(`## ${TITRES[c] || c}${SENSIBLES.has(c) ? ' (a surveiller)' : ''}`, '');
    if (c === 'fonctions') { L.push(`${ajoutes.length} fonctions ajoutees, ${retires.length} retirees (detail dans les instantanes).`, ''); continue; }
    for (const [n, f] of ajoutes) L.push(`- + \`${n}\`  (${f.join(', ')})`);
    for (const [n, f] of retires) L.push(`- - \`${n}\`  (${f.join(', ')})`);
    L.push('');
  }
  L.push('## Fichiers', '');
  for (const f of r.fichiers.ajoutes) L.push(`- + ${f}`);
  for (const f of r.fichiers.retires) L.push(`- - ${f}`);
  for (const { f, delta } of r.fichiers.modifies) L.push(`- ~ ${f} (${delta >= 0 ? '+' : ''}${delta} lignes)`);
  return L.join('\n') + '\n';
}

// ── Stockage ──────────────────────────────────────────────────────────────────

const lire = (p) => JSON.parse(readFileSync(p, 'utf8'));
const ecrire = (p, o) => { mkdirSync(dirname(p), { recursive: true }); writeFileSync(p, JSON.stringify(o, null, 1) + '\n'); };

function resoudre(ref) {
  if (ref === 'reference') return lire(join(DATA, 'reference.json'));
  if (ref === 'latest') return lire(join(DATA, 'latest.json'));
  return lire(resolve(ref));
}

function enregistrer(snap) {
  const stamp = snap.meta.pris_le.replace(/[-:]/g, '').replace(/\..*/, '').replace('T', '-');
  const nom = `${stamp}-${(snap.meta.label || snap.meta.version).replace(/[^\w.\-]/g, '_')}`;
  const chemin = join(DATA, 'runs', nom, 'snapshot.json');
  ecrire(chemin, snap);
  ecrire(join(DATA, 'latest.json'), snap);
  appendFileSync(join(DATA, 'runs.jsonl'), JSON.stringify({ ...snap.meta, sha_snapshot: sha(readFileSync(chemin)), run: nom }) + '\n');
  return chemin;
}

// ── Commandes ─────────────────────────────────────────────────────────────────

function option(args, nom) { const i = args.indexOf(nom); return i >= 0 ? args[i + 1] : undefined; }

const [cmd, ...args] = process.argv.slice(2);
const dir = resolve(option(args, '--dir') || PLUGIN_PAR_DEFAUT);

try {
  if (cmd === 'snapshot') {
    const s = instantane(dir, option(args, '--label') || '');
    console.log(`Instantane ${s.meta.version} : ${s.meta.fichiers} fichiers, ${Object.values(s.ensembles).reduce((n, e) => n + Object.keys(e).length, 0)} elements surveilles\n  ${enregistrer(s)}`);
  } else if (cmd === 'check') {
    if (!existsSync(join(DATA, 'reference.json'))) throw new Error('Pas de reference : faire "snapshot" puis "bless".');
    const s = instantane(dir, 'check');
    const chemin = enregistrer(s);
    const r = comparer(resoudre('reference'), s);
    const md = rediger(r);
    const rapport = join(DATA, 'reports', `${s.meta.pris_le.slice(0, 10)}-${r.de}-vers-${r.vers}.md`);
    mkdirSync(dirname(rapport), { recursive: true });
    writeFileSync(rapport, md);
    console.log(md, `\nInstantane : ${chemin}\nRapport : ${rapport}`);
    process.exit(r.identique ? 0 : 1);
  } else if (cmd === 'diff') {
    if (args.length < 2) throw new Error('diff <A> <B>');
    console.log(rediger(comparer(resoudre(args[0]), resoudre(args[1]))));
  } else if (cmd === 'bless') {
    const src = args[0] ? resolve(args[0]) : join(DATA, 'latest.json');
    const snap = lire(src);
    const ancienne = join(DATA, 'reference.json');
    if (existsSync(ancienne)) {
      mkdirSync(join(DATA, 'history'), { recursive: true });
      copyFileSync(ancienne, join(DATA, 'history', `reference-avant-${snap.meta.version}-${Date.now()}.json`));
    }
    ecrire(ancienne, snap);
    console.log(`Reference = ${snap.meta.version} (instantane du ${snap.meta.pris_le})`);
  } else if (cmd === 'summary') {
    const s = resoudre('reference');
    console.log(`Reference ${s.meta.version} du ${s.meta.pris_le} : ${s.meta.fichiers} fichiers`);
    for (const [c, e] of Object.entries(s.ensembles)) console.log(`  ${(TITRES[c] || c).padEnd(40)} ${Object.keys(e).length}`);
  } else {
    console.log('Usage : snapshot | check | diff <A> <B> | bless [instantane] | summary  (voir l\'en-tete du script)');
    process.exit(2);
  }
} catch (e) {
  console.error('Erreur :', e.message);
  process.exit(2);
}
