# Gérer le contenu du site ASROC

Le contenu du site (textes, images, actualités, documents, membres, coordonnées) se modifie dans **Pages CMS**, une interface web gratuite. Aucune connaissance technique n’est nécessaire : on se connecte, on modifie un formulaire, on clique sur **Enregistrer**. Le site en ligne est mis à jour automatiquement environ une minute plus tard.

Adresse de l’interface : **https://app.pagescms.org**

---

## 1. Mise en place (une seule fois, par le propriétaire du dépôt GitHub)

1. Fusionner la branche de travail dans la branche principale (`main`), pour que le site de production contienne la nouvelle structure.
2. Aller sur https://app.pagescms.org et cliquer sur **Sign in with GitHub**, avec le compte propriétaire du dépôt `09guyzo/ascor`.
3. Accepter l’installation de l’application **Pages CMS** sur GitHub et lui donner accès au dépôt `ascor` uniquement.
4. Dans Pages CMS, ouvrir le dépôt `ascor`, puis choisir la branche `main`.
5. Inviter les personnes de l’ASROC : menu **Settings → Collaborators**, saisir leur adresse e-mail, puis **Invite**.

Les personnes invitées n’ont **pas besoin de compte GitHub** : elles reçoivent un e-mail et se connectent avec un lien envoyé à leur adresse.

Pour retirer l’accès à quelqu’un, il suffit de le supprimer dans **Settings → Collaborators**.

## 2. Se connecter (personnes invitées)

1. Ouvrir https://app.pagescms.org.
2. Saisir son adresse e-mail et cliquer sur **Sign in with email**.
3. Cliquer sur le lien reçu par e-mail.
4. Ouvrir le projet **ascor**.

## 3. Ce que l’on peut modifier

| Rubrique dans Pages CMS | Ce qu’elle modifie sur le site |
|---|---|
| **Actualités et communiqués** | Liste des actualités (page Actualités et 2 dernières sur l’accueil). Catégorie « Communiqué officiel » : affiché dans la rubrique Communiqués. Sans lien externe, une page complète est créée avec le texte saisi. |
| **Agenda** | Événements à venir (les événements passés disparaissent automatiquement). |
| **Publications et documents** | Documents téléchargeables : déposer un PDF ou indiquer un lien. |
| **Nos membres** | Logo, nom, activité, présentation et site de chaque membre (page Membres et carrousel de l’accueil). |
| **Page d’accueil** | Diaporama (titres, textes, boutons, images), section « À propos » et ses 3 photos, section « S’impliquer ». |
| **En-têtes des pages** | Surtitre, titre, texte et image de fond en haut de chaque page. |
| **Gouvernance** | Instances de l’organigramme et noms des responsables (avec photo facultative). |
| **Chiffres clés de la filière** | Chiffres affichés sur la page La filière. |
| **Médiathèque** | Photos de la médiathèque. |
| **Coordonnées et réseaux sociaux** | Adresse, téléphone, e-mail, liens Facebook, LinkedIn, etc. Un réseau laissé vide n’est pas affiché. |

## 4. Bonnes pratiques

- **Deux langues** : chaque texte a un champ « (anglais) ». S’il est vide, le texte français s’affiche aussi en anglais.
- **Images** : utiliser de préférence des photos en JPEG de moins de 500 Ko, au format paysage pour les en-têtes. Toujours remplir la description de l’image (accessibilité).
- **Brouillon** : décocher **Publié** pour masquer un élément sans le supprimer.
- **Délai** : après **Enregistrer**, compter environ une minute avant de voir la modification en ligne (actualiser la page du site).
- **Validation** : comme le prévoit le cahier des charges, une personne responsable du contenu valide les informations avant publication.
- **Historique** : chaque modification est conservée dans GitHub, avec son auteur et sa date ; une erreur peut toujours être annulée.

## 5. Ce qui reste géré par le prestataire

La mise en page, le menu, les formulaires (contact et adhésion) et les textes longs des pages À propos, La filière et Actions et plaidoyer. Ces textes peuvent être rendus modifiables dans une étape suivante si l’ASROC le souhaite.

---

### Pour le prestataire

- Les contenus sont dans `content/` (YAML et Markdown) ; la configuration de l’interface est dans `.pages.yml`.
- Le site est construit avec Eleventy (`npm run build`, résultat dans `_site/`) ; Vercel lance cette commande automatiquement grâce à `vercel.json`.
- Les pages HTML de la racine sont des gabarits Liquid ; les données sont chargées par `_data/cms.js`, qui génère aussi `/i18n-content.js` (traductions anglaises des contenus).
- Aperçu local : `npm install` puis `npm start`.
