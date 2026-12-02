# Site ASROC sous WordPress

Le thème **ASROC** reproduit à l’identique le site actuel (mêmes pages, même design, version française et anglaise). Tous les contenus se modifient dans l’administration WordPress, avec les rôles d’utilisateurs standard de WordPress.

Fichier à installer : **`wordpress/dist/asroc.zip`** (dans le dépôt GitHub).

---

## 1. Hébergement

WordPress a besoin d’un hébergement **PHP + MySQL**. Vercel ne convient pas pour WordPress.

N’importe quel hébergement mutualisé avec « installation WordPress en un clic » convient, par exemple o2switch, Hostinger, OVHcloud ou LWS.

Configuration minimale : WordPress 6.3 ou plus récent, PHP 7.4 ou plus récent (PHP 8.2 conseillé), certificat SSL (https) activé.

## 2. Installation (environ 15 minutes)

1. **Installer WordPress** depuis le panneau de l’hébergeur, en choisissant la langue **Français**.
2. Se connecter à l’administration : `https://votre-domaine/wp-admin`.
3. Aller dans **Apparence → Thèmes → Ajouter un thème → Téléverser un thème**.
4. Choisir le fichier `asroc.zip`, puis cliquer sur **Installer maintenant**.
5. Cliquer sur **Activer**.

À l’activation, le thème crée automatiquement tout le site actuel :

- les 9 pages : Accueil, À propos de l’ASROC, Nos membres, La filière, Actualités et communiqués, Publications et documents, Actions et plaidoyer, Contact, Adhésion ;
- le menu principal ;
- les 5 actualités, les 7 membres et les 2 publications ;
- les textes de l’accueil, la gouvernance, les coordonnées et la médiathèque.

Il règle aussi la page d’accueil, les adresses des pages (par exemple `/a-propos/`) et le fuseau horaire de Douala.

6. **Vérifier** le site en ouvrant `https://votre-domaine/`.

> **Si les pages autres que l’accueil affichent « Page introuvable »** : il suffit d’ouvrir l’administration WordPress (`/wp-admin`) avec un compte administrateur. Le thème détecte les pages manquantes et les crée automatiquement, avec le menu, sans dupliquer ni écraser les contenus existants. Un message vert le confirme. Cela arrive quand le thème est mis à jour par remplacement ou activé par un outil de l’hébergeur. Depuis la version 1.1.0, la simple visite d’une page manquante déclenche aussi la réparation, et l’onglet **Contenus ASROC → Diagnostic** affiche l’état de chaque page avec un bouton **Réparer maintenant**. Si une extension de cache est installée (LiteSpeed Cache, WP Rocket…), la réparation vide aussi son cache.

Le site WordPress de test créé à l’installation contient une page « Sample Page » ou « Page d’exemple ». Elle peut être supprimée dans **Pages**.

## 3. Comptes et niveaux d’accès

Les comptes se créent dans **Utilisateurs → Ajouter**. Chaque personne reçoit un e-mail pour choisir son mot de passe.

| Rôle WordPress | Pour qui | Peut faire |
|---|---|---|
| **Administrateur** | Prestataire, responsable du site | Tout, y compris les extensions, les mises à jour et les comptes. |
| **Éditeur** | Responsable du contenu de l’ASROC | Tous les contenus : actualités, agenda, publications, membres, pages, menu « Contenus ASROC ». |
| **Auteur** | Rédacteur occasionnel | Rédiger et publier ses propres actualités. |
| **Contributeur** | Stagiaire, membre | Proposer des actualités, publiées après validation par un Éditeur. |

Cela correspond au cahier des charges : validation des contenus par un responsable, et plusieurs niveaux d’accès pour les administrateurs.

## 4. Où modifier quoi

| Dans l’administration | Ce que cela modifie sur le site |
|---|---|
| **Actualités et communiqués** | Liste des actualités, deux dernières actualités sur l’accueil, rubrique Communiqués. |
| **Agenda** | Événements à venir. Un événement passé disparaît automatiquement. |
| **Publications** | Documents à télécharger : déposer un PDF ou indiquer un lien. |
| **Membres** | Logos, noms, activités et présentations. Concerne la page Membres et le carrousel de l’accueil. |
| **Pages** → une page → **En-tête de la page** | Surtitre, titre, texte et image en haut de chaque page. |
| **Contenus ASROC → Coordonnées et réseaux sociaux** | Adresse, téléphone, e-mail, liens Facebook, LinkedIn, etc. Un réseau laissé vide n’est pas affiché. |
| **Contenus ASROC → Page d’accueil** | Diaporama, section « À propos » et ses photos, section « S’impliquer ». |
| **Contenus ASROC → Gouvernance** | Organigramme et noms des responsables (photo facultative). |
| **Contenus ASROC → Chiffres clés de la filière** | Chiffres de la page La filière. |
| **Contenus ASROC → Médiathèque** | Photos de la médiathèque. |
| **Apparence → Menus** | Intitulés et ordre du menu principal. Le bouton « Adhésion » est ajouté automatiquement. |

Quelques règles pratiques :

- **Deux langues** : chaque texte a un champ « (anglais) ». S’il est vide, le texte français s’affiche aussi dans la version anglaise.
- **Actualité avec article externe** : remplir « Lien vers l’article externe ».
- **Actualité ou communiqué rédigé par l’ASROC** : laisser le lien vide et écrire le texte complet dans l’éditeur. La version anglaise va dans « Texte complet (anglais) ».
- **Date d’une actualité** : c’est la date de publication, modifiable dans l’encadré « Publier ».
- **Ordre des membres et des publications** : champ « Ordre » de l’encadré « Attributs ».
- **Images** : le bouton « Choisir un fichier » ouvre la médiathèque WordPress. Utiliser des photos JPEG de moins de 500 Ko.
- **Nouvelle page libre** : **Pages → Ajouter**, en laissant le modèle « Modèle par défaut ». Elle reprend le design du site. L’ajouter ensuite au menu dans **Apparence → Menus**.

## 5. Modifier les pages avec Elementor (facultatif)

Le thème est compatible avec **Elementor** (version gratuite suffisante, Elementor 3.16 ou plus récent, avec les « conteneurs » activés, ce qui est le cas par défaut).

### Mise en place

1. Installer Elementor : **Extensions → Ajouter**, rechercher « Elementor », **Installer**, puis **Activer**.
2. Ouvrir une page dans **Pages**, puis cliquer sur **Modifier avec Elementor**.

La page s’ouvre avec toutes ses sections actuelles, rien ne disparaît. Chaque section est un bloc ASROC (par exemple « La filière · Les enjeux »).

### Ce que l’on peut faire

- **Cliquer sur une section** pour modifier ses textes, ses liens et ses images dans le panneau de gauche. Chaque champ indique le texte qu’il contient. Les traductions anglaises sont dans l’encadré **Version anglaise**.
- **Déplacer, dupliquer ou supprimer** une section par glisser-déposer.
- **Ajouter des éléments Elementor** (titre, texte, image, vidéo, bouton, colonnes…) entre les sections.
- **Réinsérer une section supprimée** depuis le panneau d’Elementor : catégories « ASROC · nom de la page ».
- **Revenir à la mise en page d’origine** : dans Elementor, menu ☰ → **Quitter vers l’éditeur WordPress**, puis bouton **Revenir à l’éditeur WordPress**.

### Ce qui reste géré dans l’administration

Les actualités, l’agenda, les publications, les membres, la gouvernance, les chiffres clés, la médiathèque, les coordonnées et le diaporama de l’accueil se modifient toujours dans leurs menus habituels.

Les sections correspondantes dans Elementor l’indiquent par un message. Elles affichent automatiquement les contenus à jour.

### À savoir

- Une fois une page construite avec Elementor, son en-tête se modifie dans Elementor. L’encadré « En-tête de la page » de WordPress n’est plus utilisé, et un message le signale.
- Les sections ASROC sont conçues pour leur page d’origine. Placée sur une autre page, une section peut perdre une partie de sa mise en forme.
- Les blocs Elementor ajoutés par l’équipe (titre, texte…) n’ont qu’une seule langue. Pour un contenu bilingue, utiliser de préférence les sections ASROC.

## 6. Veille presse automatique

Le thème recherche automatiquement les articles qui parlent de l’ASROC publiés ailleurs : Google Actualités, Bing Actualités et flux RSS de médias camerounais. Il les ajoute à **Actualités et communiqués**, **en attente de validation**.

### Fonctionnement

- **Fréquence** : la recherche tourne deux fois par jour par défaut, réglable dans **Actualités et communiqués → Veille presse**.
- **Sélection** : un article est retenu si son titre ou son résumé contient un mot-clé (par défaut « ASROC », « Association des raffineurs des oléagineux du Cameroun », « raffineurs des oléagineux ») et aucune exclusion.
- **Ce qui est importé** : le titre, la source, la date de parution, un court résumé et le lien vers l’article d’origine. Le texte intégral n’est jamais copié, pour respecter le droit d’auteur des médias.
- **Rubrique** : « L’ASROC dans la presse », ou « Institutions » pour les sites officiels (`.gov.cm`, ministères).
- **Doublons** : un article déjà présent sur le site, ou trouvé par deux sources, n’est ajouté qu’une fois.
- **Alerte** : un e-mail prévient la personne choisie quand de nouveaux articles attendent une validation. Un compteur apparaît aussi à côté du menu.

### Valider les articles

1. Ouvrir **Actualités et communiqués**, filtre **En attente**. Les articles de la veille portent la mention « Veille presse ».
2. Ouvrir un article, vérifier le titre, la catégorie et le résumé, et ajouter si besoin la traduction anglaise.
3. Cliquer sur **Publier** : l’article apparaît sur le site à sa date de parution.
4. Un article hors sujet se met à la **corbeille**. Il ne sera jamais réimporté, même après suppression définitive.

### Réglages (Actualités et communiqués → Veille presse)

- **Mots-clés et exclusions** : un par ligne. Ajouter une exclusion si un autre organisme porte le sigle ASROC (club sportif…).
- **Sources** : adresses de flux RSS, une par ligne. La plupart des sites d’information sous WordPress ont un flux à l’adresse `https://site/feed/`.
- **E-mail d’alerte** : adresse qui reçoit les alertes.
- **Lancer la veille maintenant** : déclenche une recherche immédiate. Le compte rendu par source s’affiche en bas de la page.

### À savoir

- **Planification** : WordPress lance ses tâches planifiées lors des visites du site. Sur un site peu visité, demander à l’hébergeur une tâche cron qui appelle `https://asroc-cm.org/wp-cron.php` toutes les heures.
- **Liens Google Actualités** : ils passent par une redirection de Google, qui mène bien à l’article. Les liens Bing et ceux des flux de médias pointent directement vers l’article.
- **E-mails d’alerte** : leur envoi dépend de l’hébergeur. S’ils n’arrivent pas, installer une extension d’envoi d’e-mails (par exemple WP Mail SMTP).
- **Premier lancement** : vérifier le compte rendu de la première recherche. Une source en « Erreur » peut être retirée ou corrigée.

## 7. Formulaires

Les formulaires de contact et d’adhésion envoient les messages à `support@asroc-cm.org` via le service FormSubmit, comme sur le site actuel.

À la première utilisation depuis le nouveau domaine, FormSubmit envoie un e-mail de confirmation à cette adresse : il faut cliquer sur le lien d’activation.

## 8. Sécurité et sauvegardes (recommandé)

À installer dans **Extensions → Ajouter** :

- **UpdraftPlus** : sauvegardes automatiques (par exemple chaque semaine vers Google Drive), et restauration en un clic.
- **Wordfence Security** ou **Limit Login Attempts Reloaded** : protection contre les tentatives de connexion abusives.

Pensez aussi à :

- activer les mises à jour automatiques de WordPress (**Tableau de bord → Mises à jour**) ;
- n’utiliser que des comptes nominatifs, avec des mots de passe forts.

Ces mesures répondent aux exigences du cahier des charges sur la sécurité, les sauvegardes et la restauration.

## 9. Statistiques de fréquentation

Pour respecter les règles sans bandeau de cookies, utiliser une extension sans cookie, par exemple **Independent Analytics** ou **Koko Analytics**.

---

## Pour le prestataire

- Le thème est généré à partir des gabarits du site statique (pages HTML à la racine du dépôt). Pour modifier le design :
  1. modifier ces pages ;
  2. lancer `npm install` puis `bash wordpress/tools/build-theme.sh`.
  La commande régénère `wordpress/asroc` et l’archive `wordpress/dist/asroc.zip`.
- Fichiers écrits à la main : `wordpress/asroc/style.css`, `functions.php`, `page.php`, `single-actualite.php`, `index.php`, `404.php`, `inc/*.php` (hors `seed.json`), `inc/elementor/loader.php`, `inc/elementor/class-section-widget.php`, `js/admin.js` et `wordpress/elementor.css`. Le reste est généré.
- Widgets Elementor : `wordpress/tools/elementor_gen.py` découpe chaque page en sections et transforme chaque texte, lien et image en champ. Le résultat est écrit dans `inc/elementor/sections/` et `sections.json`, et les classes dans `widgets.php`. Les identifiants des champs (`t1`, `l1`, `i1`…) dépendent de l’ordre des textes dans la section. Après une modification de la structure d’une page, les réglages déjà enregistrés dans Elementor pour cette section peuvent ne plus correspondre.
- L’import initial (`inc/seed.php`) ne s’exécute qu’une fois. Pour le relancer, supprimer l’option `asroc_seeded`. Les éléments déjà présents ne sont jamais dupliqués.
- Mettre à jour le thème sur un site en production ne modifie pas les contenus. Il suffit de téléverser le nouveau zip et de choisir « Remplacer la version installée ».
