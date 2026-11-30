#!/usr/bin/env bash
# Assemble le thème WordPress complet (wordpress/asroc) et l’archive installable wordpress/dist/asroc.zip.
# Usage (depuis la racine du dépôt) : npm install && bash wordpress/tools/build-theme.sh
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
THEME="$ROOT/wordpress/asroc"
cd "$ROOT"

python3 wordpress/tools/liquid2php.py
node wordpress/tools/export-seed.js

# Styles et scripts du site
for c in navigation pages; do
  sed "s#url('/assets/#url('../assets/#g; s#url(\"/assets/#url(\"../assets/#g" "$c.css" > "$THEME/css/$c.css"
done
cp navigation.js i18n.js "$THEME/js/"
cp wordpress/elementor.css "$THEME/css/elementor.css"

# Images réellement utilisées par le site
rm -rf "$THEME/assets" && mkdir -p "$THEME/assets"
(cd assets && find . -type f | sed 's#^\./##') | while read -r f; do
  if grep -rqF --include='*.html' --include='*.css' --include='*.yml' --include='*.md' "$f" index.html association.html membres.html filiere.html actions.html communication.html publications.html contact.html adherer.html actualite.html _includes content navigation.css pages.css; then
    mkdir -p "$THEME/assets/$(dirname "$f")" && cp "assets/$f" "$THEME/assets/$f"
  fi
done

for f in "$THEME"/*.php "$THEME"/inc/*.php "$THEME"/templates/*.php; do php -l "$f" >/dev/null; done

mkdir -p wordpress/dist && rm -f wordpress/dist/asroc.zip
(cd wordpress && zip -qr dist/asroc.zip asroc -x '*.DS_Store')
echo "Thème prêt : wordpress/dist/asroc.zip ($(du -h wordpress/dist/asroc.zip | cut -f1))"
