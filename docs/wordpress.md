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

## 5. Formulaires

Les formulaires de contact et d’adhésion envoient les messages à `support@asroc-cm.org` via le service FormSubmit, comme sur le site actuel.

À la première utilisation depuis le nouveau domaine, FormSubmit envoie un e-mail de confirmation à cette adresse : il faut cliquer sur le lien d’activation.

## 6. Sécurité et sauvegardes (recommandé)

À installer dans **Extensions → Ajouter** :

- **UpdraftPlus** : sauvegardes automatiques (par exemple chaque semaine vers Google Drive), et restauration en un clic.
- **Wordfence Security** ou **Limit Login Attempts Reloaded** : protection contre les tentatives de connexion abusives.

Pensez aussi à :

- activer les mises à jour automatiques de WordPress (**Tableau de bord → Mises à jour**) ;
- n’utiliser que des comptes nominatifs, avec des mots de passe forts.

Ces mesures répondent aux exigences du cahier des charges sur la sécurité, les sauvegardes et la restauration.

## 7. Statistiques de fréquentation

Pour respecter les règles sans bandeau de cookies, utiliser une extension sans cookie, par exemple **Independent Analytics** ou **Koko Analytics**.

---

## Pour le prestataire

- Le thème est généré à partir des gabarits du site statique (pages HTML à la racine du dépôt). Pour modifier le design :
  1. modifier ces pages ;
  2. lancer `npm install` puis `bash wordpress/tools/build-theme.sh`.
  La commande régénère `wordpress/asroc` et l’archive `wordpress/dist/asroc.zip`.
- Fichiers écrits à la main : `wordpress/asroc/style.css`, `functions.php`, `page.php`, `single-actualite.php`, `index.php`, `404.php`, `inc/*.php` (hors `seed.json`) et `js/admin.js`. Le reste est généré.
- L’import initial (`inc/seed.php`) ne s’exécute qu’une fois. Pour le relancer, supprimer l’option `asroc_seeded`. Les éléments déjà présents ne sont jamais dupliqués.
- Mettre à jour le thème sur un site en production ne modifie pas les contenus. Il suffit de téléverser le nouveau zip et de choisir « Remplacer la version installée ».
