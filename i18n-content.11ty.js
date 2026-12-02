// Génère /i18n-content.js : traductions anglaises des contenus saisis dans Pages CMS.
module.exports = class {
  data() { return { permalink: "/i18n-content.js", eleventyExcludeFromCollections: true }; }
  render({ cms }) { return "window.ASROC_I18N=" + JSON.stringify(cms.i18n) + ";\n"; }
};
