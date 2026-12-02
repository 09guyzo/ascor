"""Génère les widgets Elementor « ASROC » à partir des sections des gabarits du site.

Chaque section devient un widget dont les textes, liens et images sont des champs modifiables
(valeur par défaut = contenu actuel, version anglaise reprise du dictionnaire i18n.js).
Les parties alimentées par l’administration (actualités, membres, publications…) restent dynamiques.
"""
import html, json, os, re, subprocess

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
PAGE_LABELS = {"accueil": "Accueil", "association": "À propos", "membres": "Nos membres", "filiere": "La filière", "actions": "Actions et plaidoyer",
               "communication": "Actualités", "publications": "Publications", "contact": "Contact", "adherer": "Adhésion"}
VOID = {"img", "br", "input", "meta", "link", "hr", "source"}


def en_dictionary():
    js = ("const fs=require('fs');let s=fs.readFileSync('%s','utf8');s=s.replace(/if\\(window.ASROC_I18N\\)[^;]*;/,'').replace(/const fr=\\{\\};[\\s\\S]*$/,'module.exports=en;})();').replace('(function(){','module.exports=null;(function(){');"
          "const m={};new Function('module','localStorage','navigator','document','window',s)(m,{},{},{},{});process.stdout.write(JSON.stringify(m.exports));") % os.path.join(ROOT, "i18n.js")
    return json.loads(subprocess.check_output(["node", "-e", js]))


def load_yaml(name):
    js = "const y=require('js-yaml'),fs=require('fs');process.stdout.write(JSON.stringify(y.load(fs.readFileSync(process.argv[1],'utf8'))))"
    return json.loads(subprocess.check_output(["node", "-e", js, os.path.join(ROOT, "content", name)], cwd=ROOT))


def element_end(src, start):
    """Fin de l’élément HTML qui commence à `start` (gère l’imbrication des balises de même nom)."""
    name = re.match(r"<([a-zA-Z0-9]+)", src[start:]).group(1)
    depth, pos = 0, start
    for m in re.finditer(r"<(/?)%s\b((?:\{\{.*?\}\}|\{%%.*?%%\}|[^>{]|\{(?![{%%]))*)>" % name, src[start:]):
        depth += -1 if m.group(1) else 1
        if depth == 0:
            return start + m.end()
    raise ValueError("balise non fermée: " + name)


def split_page(body):
    """Découpe le corps d’une page : (avant, sections, après, attributs du <main>)."""
    sections, i, out_prefix, main_attrs = [], 0, None, ""
    pieces = []
    for m in re.finditer(r"<(section|nav|main|header|footer)\b[^>]*>|\{% include \"footer.html\" %\}", body):
        pass
    # repère les éléments de premier niveau intéressants dans l’ordre
    pos = 0
    head_end = element_end(body, body.index("<header"))
    prefix = body[:head_end]
    pos = head_end
    while True:
        m = re.compile(r"<(section|nav|main)\b([^>]*)>|\{% include \"footer.html\" %\}").search(body, pos)
        if not m or m.group(0).startswith("{%"):
            break
        tag, attrs = m.group(1), m.group(2)
        end = element_end(body, m.start())
        if tag == "main" and not re.search(r'class="', attrs):
            main_attrs = attrs
            inner_start = m.end()
            inner_end = end - len("</main>")
            p = inner_start
            while True:
                sm = re.compile(r"<(section|nav|div|aside)\b").search(body, p, inner_end)
                if not sm:
                    break
                se = element_end(body, sm.start())
                sections.append(body[sm.start():se])
                p = se
        else:
            sections.append(body[m.start():end])
        pos = end
    suffix = body[pos:]
    return prefix, sections, suffix, main_attrs


class Extractor:
    def __init__(self, en_dict):
        self.en = en_dict

    def label(self, ctx_tag, ctx_class, text):
        kinds = {"h1": "Titre principal", "h2": "Titre", "h3": "Sous-titre", "p": "Paragraphe", "a": "Lien – texte", "button": "Bouton", "small": "Petit texte",
                 "strong": "Texte en gras", "b": "Texte en gras", "time": "Date", "li": "Élément de liste", "figcaption": "Légende", "label": "Libellé", "legend": "Libellé", "option": "Choix"}
        kind = kinds.get(ctx_tag, "Texte")
        if re.search(r"eyebrow|kicker|statement-label|tag", ctx_class or ""):
            kind = "Surtitre / étiquette"
        excerpt = text if len(text) <= 42 else text[:40].rstrip() + "…"
        return f"{kind} — « {excerpt} »"

    def run(self, src):
        """Remplace textes, liens et images littéraux par des champs ; renvoie (source modifiée, champs)."""
        fields, out, pos = [], [], 0
        stack = []
        skip_depth = 0
        counters = {"t": 0, "l": 0, "i": 0, "a": 0}
        last_link_text = [""]

        def new(kind):
            counters[kind] += 1
            return f"{kind}{counters[kind]}"

        token = re.compile(r"<!--.*?-->|<(/?)([a-zA-Z0-9]+)((?:\{\{.*?\}\}|\{%.*?%\}|[^>{]|\{(?![{%]))*)>|\{\{.*?\}\}|\{%.*?%\}", re.S)
        for m in token.finditer(src):
            text = src[pos:m.start()]
            out.append(self.text(text, stack, skip_depth, fields, new))
            pos = m.end()
            if m.group(2):
                closing, name, attrs = m.group(1), m.group(2).lower(), m.group(3)
                if closing:
                    while stack and stack[-1][0] != name:
                        stack.pop()
                    if stack:
                        stack.pop()
                    if name in ("script", "style", "form", "iframe", "select", "textarea"):
                        skip_depth = max(0, skip_depth - 1)
                    out.append(m.group(0))
                    continue
                if name in ("script", "style", "form", "iframe", "select", "textarea") and not attrs.rstrip().endswith("/"):
                    skip_depth += 1
                cls = re.search(r'class="([^"]*)"', attrs)
                if not skip_depth:
                    attrs = self.attrs(name, attrs, fields, new)
                out.append("<" + name + attrs + ">")
                if name not in VOID and not attrs.rstrip().endswith("/"):
                    stack.append((name, cls.group(1) if cls else ""))
            else:
                out.append(m.group(0))
        out.append(self.text(src[pos:], stack, skip_depth, fields, new))
        return "".join(out), fields

    def text(self, text, stack, skip_depth, fields, new):
        raw = text
        stripped = raw.strip()
        if skip_depth or not stripped or not re.search(r"[A-Za-zÀ-ÿ0-9]", stripped) or "{" in stripped:
            return raw
        value = html.unescape(stripped)
        tag, cls = stack[-1] if stack else ("", "")
        key = new("t")
        fields.append({"key": key, "type": "textarea" if len(value) > 70 else "text", "label": self.label(tag, cls, value), "default": value, "en": self.en.get(value, "")})
        lead = raw[: len(raw) - len(raw.lstrip())]
        trail = raw[len(raw.rstrip()):]
        return f"{lead}<?php asroc_t($w['{key}'], $w['{key}_en']); ?>{trail}"

    def attrs(self, name, attrs, fields, new):
        def rep(m):
            attr, val = m.group(1), m.group(2)
            if "{{" in val or "{%" in val or not val or val.startswith("#") or val.startswith("mailto:") or val.startswith("tel:"):
                return m.group(0)
            if attr == "href" and name == "a":
                key = new("l")
                fields.append({"key": key, "type": "url", "label": "Lien – adresse", "default": html.unescape(val)})
                return f' href="<?php echo esc_url(asroc_url($w[\'{key}\'])); ?>"'
            if attr == "src" and name == "img":
                key = new("i")
                fields.append({"key": key, "type": "media", "label": "Image", "default": html.unescape(val)})
                return f' src="<?php echo esc_url(asroc_url($w[\'{key}\'])); ?>"'
            if attr == "alt" and re.search(r"[A-Za-zÀ-ÿ]", val):
                key = new("a")
                v = html.unescape(val)
                fields.append({"key": key, "type": "text", "label": "Image – description", "default": v, "en": self.en.get(v, "")})
                return f' alt="<?php echo esc_attr($w[\'{key}\']); asroc_t_pair($w[\'{key}\'], $w[\'{key}_en\']); ?>"'
            return m.group(0)
        return re.sub(r'\s(href|src|alt)="([^"]*)"', rep, attrs)


def section_title(page, html_src):
    if re.match(r'(\{%[^%]*%\})?<section class="(hero|contact-hero)', html_src):
        return "En-tête de page"
    if "ar-slider" in html_src[:120]:
        return "Diaporama"
    if "ar-partners" in html_src[:120]:
        return "Acteurs de la filière"
    for pat in (r'class="(?:section-kicker|eyebrow|ar-eyebrow)"[^>]*>([^<{]+)<', r"<h1[^>]*>([^<{]+)<", r"<h2[^>]*>([^<{]+)<", r'aria-label="([^"{]+)"'):
        m = re.search(pat, html_src)
        if m:
            return html.unescape(m.group(1).strip())
    if "subnav" in html_src[:80] or "quicknav" in html_src[:80]:
        return "Sous-menu"
    if "hero" in html_src[:60]:
        return "En-tête de page"
    if "cta-section" in html_src[:60]:
        return "Bandeau d’appel"
    return "Section"


DYNAMIC_NOTES = [
    ("cms.communiques", "Les communiqués se modifient dans le menu « Actualités et communiqués » (catégorie « Communiqué officiel »)."),
    ("cms.actualites", "Les actualités et communiqués se modifient dans le menu « Actualités et communiqués »."),
    ("cms.agenda", "Les événements se modifient dans le menu « Agenda »."),
    ("cms.publications", "Les documents se modifient dans le menu « Publications »."),
    ("cms.membres", "Les membres se modifient dans le menu « Membres »."),
    ("cms.gouvernance", "L’organigramme et les responsables se modifient dans « Contenus ASROC → Gouvernance »."),
    ("cms.filiere", "Les chiffres clés se modifient dans « Contenus ASROC → Chiffres clés de la filière »."),
    ("cms.mediatheque", "Les photos se modifient dans « Contenus ASROC → Médiathèque »."),
    ("cms.accueil.slides", "Les diapositives se modifient dans « Contenus ASROC → Page d’accueil »."),
    ("cms.accueil.apropos_images", "Les trois photos se modifient dans « Contenus ASROC → Page d’accueil »."),
    ("assign s = cms.site", "Les coordonnées se modifient dans « Contenus ASROC → Coordonnées et réseaux sociaux »."),
]


def literalize(src, page_key, seed):
    """Remplace les valeurs de réglages simples (en-tête, sections de l’accueil) par leur texte, pour qu’elles deviennent des champs Elementor."""
    pages = seed["pages"]
    if page_key in pages:
        ph = pages[page_key]
        src = src.replace("{%% assign ph = cms.pages.%s %%}" % page_key, "")
        for k in ("surtitre", "titre", "texte"):
            src = src.replace("{{ ph.%s | escape }}" % k, html.escape(ph.get(k, ""), quote=False))
        src = src.replace("{{ ph.image | default: cms.site.banniere }}", "{{ w.hero_image | default: cms.site.banniere }}")
    acc = seed["accueil"]
    for var, data in (("ap", acc.get("apropos", {})), ("en", acc.get("engager", {}))):
        src = re.sub(r"\{%% assign %s = cms\.accueil\.\w+ %%\}" % var, "", src)
        src = re.sub(r"\{%% if %s\.(\w+) != blank %%\}(.*?)\{%% endif %%\}" % var, lambda m: m.group(2) if data.get(m.group(1)) else "", src, flags=re.S)
        for k, v in data.items():
            if isinstance(v, str) and not k.endswith("_en"):
                if k == "image":
                    src = src.replace("{{ %s.image }}" % var, v)
                else:
                    src = src.replace("{{ %s.%s | escape }}" % (var, k), html.escape(v, quote=False))
    return src
