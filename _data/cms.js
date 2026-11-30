// Charge les contenus modifiables (dossier content/, géré avec Pages CMS) pour les gabarits du site.
const fs = require("fs");
const path = require("path");
const yaml = require("js-yaml");
const matter = require("gray-matter");

const ROOT = path.join(__dirname, "..", "content");
const MOIS_FR = ["janv.", "févr.", "mars", "avr.", "mai", "juin", "juil.", "août", "sept.", "oct.", "nov.", "déc."];
const MOIS_EN = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];

function readYaml(name) {
  const file = path.join(ROOT, name);
  return fs.existsSync(file) ? yaml.load(fs.readFileSync(file, "utf8")) || {} : {};
}

function isoDate(value) {
  if (!value) return "";
  if (value instanceof Date) return value.toISOString().slice(0, 10);
  return String(value).slice(0, 10);
}

function withDates(item) {
  const iso = isoDate(item.date);
  item.date = iso;
  if (iso) {
    const [y, m, d] = iso.split("-").map(Number);
    item.date_fr = item.date_affichee || `${d} ${MOIS_FR[m - 1]} ${y}`;
    item.date_en = item.date_affichee_en || item.date_affichee || `${d} ${MOIS_EN[m - 1]} ${y}`;
  } else {
    item.date_fr = item.date_affichee || "";
    item.date_en = item.date_affichee_en || item.date_affichee || "";
  }
  return item;
}

function readCollection(folder) {
  const dir = path.join(ROOT, folder);
  if (!fs.existsSync(dir)) return [];
  return fs.readdirSync(dir)
    .filter((f) => f.endsWith(".md"))
    .map((f) => {
      const { data, content } = matter(fs.readFileSync(path.join(dir, f), "utf8"));
      return { slug: f.replace(/\.md$/, ""), ...data, corps: content.trim() };
    })
    .filter((item) => item.publie !== false);
}

// Paires français → anglais pour le sélecteur de langue (i18n.js), tirées de tous les champs « _en ».
function collectPairs(node, pairs) {
  if (Array.isArray(node)) node.forEach((n) => collectPairs(n, pairs));
  else if (node && typeof node === "object") {
    for (const [key, value] of Object.entries(node)) {
      if (key.endsWith("_en") && !key.startsWith("date") && typeof value === "string" && value.trim()) {
        const fr = node[key.slice(0, -3)];
        if (typeof fr === "string" && fr.trim() && fr.trim() !== value.trim()) pairs[fr.trim()] = value.trim();
      } else collectPairs(value, pairs);
    }
  }
  return pairs;
}

module.exports = function () {
  const byDateDesc = (a, b) => (b.date || "").localeCompare(a.date || "");
  const byOrder = (a, b) => (a.ordre ?? 999) - (b.ordre ?? 999);

  const actualites = readCollection("actualites").map(withDates).sort(byDateDesc);
  const agenda = readCollection("agenda").map(withDates).sort((a, b) => (a.date || "").localeCompare(b.date || ""));
  const today = new Date().toISOString().slice(0, 10);

  const data = {
    site: readYaml("site.yml"),
    accueil: readYaml("accueil.yml"),
    pages: readYaml("pages.yml"),
    gouvernance: readYaml("gouvernance.yml"),
    filiere: readYaml("filiere.yml"),
    mediatheque: readYaml("mediatheque.yml"),
    actualites,
    actualites_presse: actualites.filter((a) => a.categorie !== "communique"),
    communiques: actualites.filter((a) => a.categorie === "communique"),
    articles_internes: actualites.filter((a) => !a.lien),
    agenda_a_venir: agenda.filter((e) => !e.date || e.date >= today),
    publications: readCollection("publications").sort(byOrder),
    membres: readCollection("membres").sort(byOrder),
  };
  data.i18n = collectPairs(data, {});
  [...actualites, ...agenda].forEach((i) => { if (i.date_fr && i.date_en && i.date_fr !== i.date_en) data.i18n[i.date_fr] = i.date_en; });
  return data;
};
