// Exporte les contenus actuels (dossier content/) en JSON pour l’import initial dans WordPress (inc/seed.json).
const fs = require("fs");
const path = require("path");
const yaml = require("js-yaml");
const matter = require("gray-matter");

const ROOT = path.join(__dirname, "..", "..");
const C = path.join(ROOT, "content");
const y = (f) => yaml.load(fs.readFileSync(path.join(C, f), "utf8")) || {};
const coll = (d) => !fs.existsSync(path.join(C, d)) ? [] : fs.readdirSync(path.join(C, d)).filter((f) => f.endsWith(".md")).map((f) => {
  const { data, content } = matter(fs.readFileSync(path.join(C, d, f), "utf8"));
  for (const k of Object.keys(data)) if (data[k] instanceof Date) data[k] = data[k].toISOString().slice(0, 10);
  return { slug: f.replace(/\.md$/, ""), ...data, corps: content.trim() };
});

const seed = {
  site: y("site.yml"), accueil: y("accueil.yml"), pages: y("pages.yml"), gouvernance: y("gouvernance.yml"),
  filiere: y("filiere.yml"), mediatheque: y("mediatheque.yml"),
  actualites: coll("actualites"), agenda: coll("agenda"), publications: coll("publications"), membres: coll("membres"),
};
const out = process.argv[2] || path.join(ROOT, "wordpress", "asroc", "inc", "seed.json");
fs.writeFileSync(out, JSON.stringify(seed, null, 1));
console.log("seed.json :", seed.actualites.length, "actualités,", seed.membres.length, "membres,", seed.publications.length, "publications");
