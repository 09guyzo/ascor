"""Convertit les gabarits Liquid du site (racine du dépôt) en gabarits PHP du thème WordPress `wordpress/asroc`.

Usage : python3 wordpress/tools/liquid2php.py   (depuis la racine du dépôt)
Ne gère que le sous-ensemble de Liquid utilisé par ces gabarits.
"""
import json, os, re, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
THEME = os.path.join(ROOT, "wordpress", "asroc")
PAGES = {  # fichier source -> (fichier du thème, clé, nom du modèle)
    "index.html": ("front-page.php", "accueil", None),
    "association.html": ("templates/a-propos.php", "association", "À propos de l’ASROC"),
    "membres.html": ("templates/membres.php", "membres", "Nos membres"),
    "filiere.html": ("templates/filiere.php", "filiere", "La filière"),
    "actions.html": ("templates/actions.php", "actions", "Actions et plaidoyer"),
    "communication.html": ("templates/actualites.php", "communication", "Actualités et communiqués"),
    "publications.html": ("templates/publications.php", "publications", "Publications et documents"),
    "contact.html": ("templates/contact.php", "contact", "Contact"),
    "adherer.html": ("templates/adhesion.php", "adherer", "Adhésion"),
}

def path_expr(expr, loops):
    """a.b[0].c / cms.x / forloop.index0 -> expression PHP."""
    expr = expr.strip()
    if expr.startswith('"') or expr.startswith("'"):
        return "'" + expr.strip("\"'").replace("'", "\\'") + "'"
    if re.fullmatch(r"-?\d+", expr):
        return expr
    if expr in ("true", "false"):
        return expr
    if expr.startswith("forloop."):
        i = loops[-1]
        return {"forloop.index0": f"${i}", "forloop.index": f"(${i}+1)", "forloop.first": f"(${i}===0)"}[expr]
    m = re.match(r"([A-Za-z_]\w*)(.*)", expr)
    base, rest = m.group(1), m.group(2)
    out = "$" + base
    for part in re.findall(r"\.(\w+)|\[([^\]]+)\]", rest):
        key, idx = part
        if key == "size":
            return f"count((array)({out} ?? []))"
        out += f"['{key}']" if key else f"[{path_expr(idx, loops)}]"
    return out

def value_expr(src, loops):
    parts = [p.strip() for p in re.split(r"\|(?=(?:[^\"']*[\"'][^\"']*[\"'])*[^\"']*$)", src)]
    val = f"({path_expr(parts[0], loops)} ?? '')" if not re.fullmatch(r"\d+|\".*\"|'.*'", parts[0]) else path_expr(parts[0], loops)
    mode = "raw"
    for f in parts[1:]:
        name, _, arg = f.partition(":")
        name, arg = name.strip(), arg.strip()
        if name == "escape": mode = "html"
        elif name == "default": val = f"asroc_default({val}, {value_expr(arg, loops)[0]})"
        elif name == "remove": val = f"str_replace({path_expr(arg, loops)}, '', {val})"
        elif name == "json": mode = "json"
        elif name == "rs_label": val = f"asroc_rs_label({val})"
        elif name == "markdownify": mode = "content"
        elif name == "split": val = f"explode({path_expr(arg, loops)}, {val})"
        elif name == "where":
            k, v = [a.strip() for a in arg.split(",")]
            val = f"asroc_where({val}, {path_expr(k, loops)}, {path_expr(v, loops)})"
        else: raise ValueError("filtre inconnu: " + name)
    return val, mode

def output(src, loops, attr_ctx):
    val, mode = value_expr(src, loops)
    if mode == "json": return f"<?php echo wp_json_encode({val}); ?>"
    if mode == "content": return f"<?php echo wp_kses_post({val}); ?>"
    if mode == "html": return f"<?php echo esc_html({val}); ?>"
    # valeurs brutes : liens et images -> URL résolue si dans un attribut href/src
    if attr_ctx in ("href", "src", "url"): return f"<?php echo esc_url(asroc_url({val})); ?>"
    return f"<?php echo esc_attr({val}); ?>"

def condition(src, loops):
    src = src.strip()
    m = re.fullmatch(r"(.+?)\s*(!=|==|>|<)\s*(.+)", src)
    if not m:
        return f"!empty({path_expr(src, loops)})" if not src.startswith("forloop") else path_expr(src, loops)
    a, op, b = m.groups()
    if b.strip() == "blank":
        return f"{'!' if op == '!=' else ''}empty({path_expr(a, loops)})"
    return f"({path_expr(a, loops)} {'!==' if op=='!=' else '===' if op=='==' else op} {path_expr(b, loops)})"

def convert(text):
    loops, out, pos, case_var, case_first = [], [], 0, [], []
    for m in re.finditer(r"\{\{-?(.*?)-?\}\}|\{%-?\s*(.*?)\s*-?%\}", text, re.S):
        chunk = text[pos:m.start()]
        out.append(chunk)
        pos = m.end()
        attr = re.search(r"(href|src)=\"[^\"]*$|url\('[^']*$", "".join(out)[-300:])
        attr_ctx = (attr.group(1) or "url") if attr else None
        if m.group(1) is not None:
            out.append(output(m.group(1), loops, attr_ctx)); continue
        tag = m.group(2)
        name, _, rest = tag.partition(" ")
        rest = rest.strip()
        if name == "for":
            var, _, coll = rest.partition(" in ")
            limit = re.search(r"limit:\s*(\d+)", coll)
            coll = re.sub(r"\s*limit:\s*\d+", "", coll).strip()
            if re.fullmatch(r"\((\d+)\.\.(\d+)\)", coll):
                a, b = re.fullmatch(r"\((\d+)\.\.(\d+)\)", coll).groups(); coll_php = f"range({a}, {b})"
            else:
                coll_php = f"array_values((array)({path_expr(coll, loops)} ?? []))"
            if limit: coll_php = f"array_slice({coll_php}, 0, {limit.group(1)})"
            idx = f"__i_{var.strip()}"
            loops.append(idx)
            out.append(f"<?php foreach ({coll_php} as ${idx} => ${var.strip()}): ?>")
        elif name == "endfor": loops.pop(); out.append("<?php endforeach; ?>")
        elif name == "if": out.append(f"<?php if ({condition(rest, loops)}): ?>")
        elif name == "unless": out.append(f"<?php if (!({condition(rest, loops)})): ?>")
        elif name == "elsif": out.append(f"<?php elseif ({condition(rest, loops)}): ?>")
        elif name == "else": out.append("<?php else: ?>")
        elif name in ("endif", "endunless"): out.append("<?php endif; ?>")
        elif name == "assign":
            var, _, expr = rest.partition("=")
            out.append(f"<?php ${var.strip()} = {value_expr(expr.strip(), loops)[0]}; ?>")
        elif name == "capture":
            out.append("<?php ob_start(); ?>"); case_var.append(rest)
        elif name == "endcapture":
            out.append(f"<?php ${case_var.pop()} = ob_get_clean(); ?>")
        elif name == "case":
            case_var.append(path_expr(rest, loops)); case_first.append(True)
        elif name == "when":
            kw = "if" if case_first[-1] else "elseif"; case_first[-1] = False
            out.append(f"<?php {kw} ({case_var[-1]} == {rest}): ?>")
        elif name == "endcase": case_var.pop(); case_first.pop(); out.append("<?php endif; ?>")
        elif name == "include" and "footer.html" in rest: out.append("<?php asroc_footer_markup($cms); ?>")
        elif name == "render" and "reseaux.html" in rest: out.append("<?php asroc_reseaux($s['reseaux'] ?? []); ?>")
        else: raise ValueError("balise inconnue: " + tag)
    out.append(text[pos:])
    return "".join(out)

def rewrite_links(html):
    # liens internes /page.html#ancre -> pages WordPress ; ressources /assets -> thème
    html = re.sub(r'href="/([a-z]+)\.html(#[^"]*)?"', lambda m: f'href="<?php echo esc_url(asroc_link(\'{m.group(1)}\')); ?>{m.group(2) or ""}"', html)
    html = re.sub(r'href="/(#[^"]*)?"', lambda m: f'href="<?php echo esc_url(home_url(\'/\')); ?>{m.group(1) or ""}"', html)
    html = re.sub(r'(src|href)="(/assets/[^"]+)"', lambda m: f'{m.group(1)}="<?php echo esc_url(asroc_url(\'{m.group(2)}\')); ?>"', html)
    html = html.replace("'/communication.html#actualites'", "asroc_link('communication').'#actualites'")
    return html

def finalize(php, dest):
    php = php.replace("/communication.html#actualites", "<?php echo esc_url(asroc_link('communication')); ?>#actualites")
    php = re.sub(r"/actualites/<\?php echo esc_url\(asroc_url\(\(\$(\w+)\['slug'\] \?\? ''\)\)\); \?>\.html", r"<?php echo esc_url($\1['url'] ?? ''); ?>", php)
    assert ".html" not in re.sub(r'https?://[^"]+', "", php), dest
    assert "{{" not in php and "{%" not in php, dest
    return re.sub(r"\n{3,}", "\n\n", php)


def to_php(src, dest):
    return finalize(convert(rewrite_links(src)), dest)


def main():
    import elementor_gen as eg
    os.makedirs(os.path.join(THEME, "templates"), exist_ok=True)
    os.makedirs(os.path.join(THEME, "css"), exist_ok=True)
    sections_dir = os.path.join(THEME, "inc", "elementor", "sections")
    os.makedirs(sections_dir, exist_ok=True)
    for f in os.listdir(sections_dir):
        os.remove(os.path.join(sections_dir, f))
    en_dict, seed = eg.en_dictionary(), {"pages": eg.load_yaml("pages.yml"), "accueil": eg.load_yaml("accueil.yml")}
    extractor = eg.Extractor(en_dict)
    registry = {"pages": {}, "widgets": []}
    for src, (dest, key, tpl_name) in PAGES.items():
        s = open(os.path.join(ROOT, src), encoding="utf-8").read()
        head = s[:s.index("<body")]
        styles = re.findall(r"<style>(.*?)</style>", head, re.S)
        css = "\n".join(styles).replace("url('/assets/", "url('../assets/").replace('url("/assets/', 'url("../assets/')
        open(os.path.join(THEME, "css", f"page-{key}.css"), "w", encoding="utf-8").write(css)
        uses_pages_css = "/pages.css" in head
        body = s[s.index(">", s.index("<body")) + 1:]
        body = body[:body.rindex('<script src="/navigation.js"')]
        body = re.sub(r'(<nav[^>]*aria-label="Navigation principale">)(.*?)(</nav>)',
                      lambda m: m.group(1) + "<?php asroc_nav_links('" + re.search(r'class="([\w-]+)" href="/adherer.html"', m.group(2)).group(1) + "'); ?>" + m.group(3), body, count=1, flags=re.S)
        # Version d’origine
        designed = to_php(body, dest)
        # Version Elementor : en-tête + contenu Elementor + pied de page
        prefix, sections, suffix, main_attrs = eg.split_page(body)
        wrap_open = f"<main{main_attrs}>" if main_attrs or "<main>" in body else '<div class="asroc-elementor-content">'
        wrap_close = "</main>" if wrap_open.startswith("<main") else "</div>"
        elementor = to_php(prefix, dest) + wrap_open + "<?php asroc_elementor_content(); ?>" + wrap_close + to_php(suffix, dest)
        names = []
        for n, sec in enumerate(sections, 1):
            lit = eg.literalize(sec, key, seed)
            replaced, fields = extractor.run(lit)
            if "w.hero_image" in lit:
                fields.insert(0, {"key": "hero_image", "type": "media", "label": "Image de fond (vide = image par défaut du site)", "default": ""})
            php = finalize(convert(rewrite_links(replaced)), f"{key}-{n}")
            name = f"asroc-{key}-{n}"
            open(os.path.join(sections_dir, f"{key}-{n}.php"), "w", encoding="utf-8").write("<?php defined('ABSPATH') || exit; ?>" + php)
            notes = [note for marker, note in eg.DYNAMIC_NOTES if marker in lit]
            registry["widgets"].append({"name": name, "page": key, "title": f"{eg.PAGE_LABELS[key]} · {eg.section_title(key, lit)}", "file": f"{key}-{n}.php", "fields": fields, "notes": notes})
            names.append(name)
        registry["pages"][key] = names
        header = "<?php\n"
        if tpl_name: header += f"/**\n * Template Name: {tpl_name}\n */\n"
        header += f"$cms = asroc_cms('{key}');\nasroc_page_start('{key}', {'true' if uses_pages_css else 'false'});\n"
        header += "if (asroc_is_elementor_page()) :\n?>"
        php = header + elementor + "<?php else : ?>" + designed + "<?php endif;\nasroc_page_end();\n"
        open(os.path.join(THEME, dest), "w", encoding="utf-8").write(php)
        print("écrit", dest, "-", len(sections), "sections Elementor")
    open(os.path.join(THEME, "inc", "elementor", "sections.json"), "w", encoding="utf-8").write(json.dumps(registry, ensure_ascii=False, indent=1))
    classes = "".join(f"class Asroc_W_{w['name'][6:].replace('-', '_')} extends Asroc_Section_Widget {{ protected static $asroc_name = '{w['name']}'; }}\n" for w in registry["widgets"])
    open(os.path.join(THEME, "inc", "elementor", "widgets.php"), "w", encoding="utf-8").write("<?php\n/** Widgets générés par wordpress/tools/liquid2php.py — ne pas modifier à la main. */\ndefined('ABSPATH') || exit;\n" + classes)


if __name__ == "__main__":
    main()
