// Construction du site : les pages HTML de la racine sont des gabarits Liquid alimentés par content/ (voir _data/cms.js).
module.exports = function (eleventyConfig) {
  ["assets", "navigation.css", "pages.css", "navigation.js", "i18n.js"].forEach((p) => eleventyConfig.addPassthroughCopy(p));
  // Chaque page garde son adresse actuelle (ex. /association.html), sans dossier.
  eleventyConfig.addGlobalData("permalink", "{{ page.filePathStem }}.html");
  eleventyConfig.addFilter("rs_label", (key) => ({ facebook: "Facebook", linkedin: "LinkedIn", x: "X (Twitter)", youtube: "YouTube", instagram: "Instagram", whatsapp: "WhatsApp" })[key] || key);
  const md = require("markdown-it")({ html: true, linkify: true });
  eleventyConfig.addFilter("markdownify", (t) => md.render(t || ""));
  eleventyConfig.setServerPassthroughCopyBehavior("passthrough");
  return { dir: { input: ".", includes: "_includes", data: "_data", output: "_site" }, templateFormats: ["html", "liquid", "11ty.js"], htmlTemplateEngine: "liquid" };
};
