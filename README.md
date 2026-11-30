# ASROC — maquette du site

Site de l’Association des Raffineurs des Oléagineux du Cameroun.

## Version WordPress

Le site existe aussi sous forme de thème WordPress, identique au site actuel, avec tous les contenus modifiables dans l’administration WordPress et les rôles d’utilisateurs standard (Administrateur, Éditeur, Auteur…).

Fichier à installer : `wordpress/dist/asroc.zip`. Le thème est compatible avec Elementor : chaque section du site y devient un bloc modifiable. Mode d’emploi complet : `docs/wordpress.md`.

Les deux versions sont des alternatives : une fois le site passé sous WordPress, c’est l’administration WordPress qui fait foi pour les contenus.

## Gestion du contenu (version Vercel)

Les textes, images, actualités, documents, membres et coordonnées se modifient sans toucher au code, dans **Pages CMS** (https://app.pagescms.org). Voir `docs/guide-administration.md`.

## Déploiement Vercel

Le site est construit avec Eleventy à partir des gabarits HTML de la racine et des contenus de `content/`. `vercel.json` indique à Vercel la commande (`npm run build`) et le dossier publié (`_site`) : aucun réglage n’est nécessaire dans le tableau de bord. Chaque modification enregistrée dans Pages CMS déclenche un nouveau déploiement.

Aperçu local : `npm install`, puis `npm start`.

## Fichiers

- `index.html` : page d’accueil.
- `content/` : contenus modifiables (gérés avec Pages CMS, configuration dans `.pages.yml`).
- `_data/cms.js`, `_includes/`, `eleventy.config.js` : construction du site à partir des contenus.
- `actualite.html` : gabarit des pages d’actualités publiées sans lien externe.
- `docs/guide-administration.md` : guide d’utilisation de Pages CMS (version Vercel).
- `wordpress/` : thème WordPress (`asroc/`), archive installable (`dist/asroc.zip`) et outils de génération (`tools/`) ; voir `docs/wordpress.md`.
- `association.html` : présentation de l’association, de ses objectifs, de son histoire et de son rôle dans la filière.
- `contact.html` : page contact et formulaire avec champ entreprise conditionnel.
- `adherer.html` : formulaire de demande d’adhésion avec pièces jointes.
- `filiere.html` : la filière oléagineuse (activités, chaîne de valeur, enjeux, perspectives).
- `actions.html` : actions et plaidoyer (structuration, qualité, lutte contre les pratiques illicites).
- `publications.html` : publications et documents téléchargeables.
- `pages.css` : styles partagés des pages institutionnelles.
- `docs/conformite-cahier-des-charges.md` : comparaison du site avec le cahier des charges de l’ASROC.
- `assets/` : fichiers logo fournis séparément.
- `design/asroc-flyer.svg` : visuel flyer.
- `source/` : maquette HTML complète et prototype du slider.

Le formulaire envoie les messages à `support@asroc-cm.org` via FormSubmit. Le destinataire doit confirmer l’activation de la première soumission reçue par e-mail.

Le formulaire d’adhésion transmet les dossiers à `support@asroc-cm.org` via FormSubmit. Les pièces jointes sont limitées à 10 Mo au total.

- `communication.html` : actualités et communiqués, agenda et médiathèque.
- `navigation.css` : règle partagée de menu fixe à inclure sur les nouvelles pages avec `<link rel="stylesheet" href="/navigation.css">`.
