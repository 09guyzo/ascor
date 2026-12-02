# Conformité du site au cahier des charges de l’ASROC

Ce document compare la maquette actuelle du site (`09guyzo/ascor`) au cahier des charges fourni par l’ASROC. Il liste ce qui est conforme, ce qui a été ajusté et ce qui reste à décider ou à fournir.

Légende : **Conforme** · **Ajusté** (modifié pour être conforme) · **À fournir** (contenu attendu de l’ASROC) · **À décider** (choix technique ou budgétaire).

## 3. Rubriques

| # | Rubrique demandée | Statut | Où sur le site |
|---|---|---|---|
| 1 | Accueil : présentation, actualités récentes, accès rapide | **Ajusté** | `index.html`. La section « Actualités & récits » devient « Actualités récentes » avec des articles datés et un lien vers toutes les actualités. Les boutons mènent aux nouvelles pages. |
| 2 | À propos : historique, missions, vision, gouvernance, organisation | **Ajusté** | `association.html`. Ajout de la section **Gouvernance et organisation** (Assemblée générale, Bureau exécutif, Secrétariat permanent, groupes de travail). |
| 3 | Nos membres | **Conforme** | `membres.html` |
| 4 | La filière : activités, enjeux, perspectives | **Ajusté** | Nouvelle page `filiere.html` |
| 5 | Actualités et communiqués | **Ajusté** | `communication.html`, refaite. Elle contient une vraie liste d’actualités datées et sourcées avec un filtre, plus les sections Communiqués, Agenda et Médiathèque. Avant, il n’y avait que des cartes vides. |
| 6 | Publications et documents téléchargeables | **Ajusté** | Nouvelle page `publications.html` : documents en PDF, filtres par type, mention sur les documents réservés. |
| 7 | Actions et plaidoyer (structuration, qualité, pratiques illicites) | **Ajusté** | Nouvelle page `actions.html`, organisée autour des trois axes du cahier, plus le dialogue institutionnel et la méthode. |
| 8 | Contact : coordonnées, formulaire, réseaux sociaux | **Conforme** pour le formulaire et l’e-mail. **À fournir** pour les réseaux sociaux | `contact.html` |
| 9 | Espace membres (optionnel) | **Phase 2** | Le cahier recommande de commencer par un site institutionnel simple. Aucun espace membres n’est publié pour l’instant. |

Le menu principal reprend les 8 intitulés définitifs fournis par l’ASROC, dans cet ordre : Accueil, À propos de l’ASROC, Nos membres, La filière, Actualités, Publications, Actions et plaidoyer, Contact. Les intitulés « Actualités » et « Publications » ont été raccourcis à la demande ; les pages gardent leurs titres complets. Le bouton Adhésion est conservé à côté. Le menu se replie en menu hamburger en dessous de 1180 px de large.

## 4. Langues et présentation

| Exigence | Statut | Commentaire |
|---|---|---|
| Français et anglais | **Ajusté** | Toutes les nouvelles pages et sections sont traduites, ainsi que les textes alternatifs des images et les exemples dans les formulaires qui manquaient (`i18n.js`). |
| Ordinateur, tablette, téléphone | **Ajusté** | Vérifié à 1440, 1024, 800 et 390 px. Le menu ne déborde plus sur tablette. Le bouton de menu vide qui apparaissait sur ordinateur a été supprimé. |
| Design professionnel et identité ASROC | **Conforme** | Mêmes couleurs, typographies et composants sur toutes les pages (`pages.css`). |
| Maquette avant développement | **Conforme** | Le site actuel tient lieu de maquette à faire valider par l’ASROC. |
| Contenus validés par l’ASROC | **À fournir** | Voir la liste « Contenus à fournir » plus bas. |

## 5. Fonctionnalités d’administration — **Ajusté**

Les contenus se modifient sans connaissance technique dans **Pages CMS** (https://app.pagescms.org) : actualités et communiqués, agenda, publications à télécharger, membres, diaporama et sections de l’accueil, en-têtes des pages, gouvernance, chiffres clés, médiathèque, coordonnées et réseaux sociaux. Chaque texte a sa version anglaise. Les personnes invitées par e-mail se connectent sans compte GitHub ; l’accès se retire en un clic. Chaque modification est historisée dans GitHub et publiée automatiquement par Vercel.

**Version WordPress** (`wordpress/dist/asroc.zip`, voir `docs/wordpress.md`) : mêmes contenus modifiables dans l’administration WordPress, avec des niveaux d’accès (Administrateur, Éditeur, Auteur, Contributeur), ce qui couvre l’exigence d’« attribuer différents niveaux d’accès aux administrateurs ».

Limite de la version Vercel : Pages CMS ne propose pas de rôles différenciés (tous les invités peuvent modifier tous les contenus). Les textes longs des pages À propos, La filière et Actions et plaidoyer restent dans le code. Mode d’emploi : `docs/guide-administration.md`.

## 5–7. Sécurité, statistiques, livrables

| Exigence | Statut | Commentaire |
|---|---|---|
| Sécurisation des formulaires | **Conforme** | FormSubmit, champ piège anti-robots (`_honey`) et captcha FormSubmit par défaut. Pièces jointes limitées à 10 Mo. |
| Suivi de fréquentation conforme | **Ajusté** | Le script Vercel Web Analytics est ajouté sur toutes les pages. Il ne pose pas de cookie, donc aucun bandeau de consentement n’est nécessaire. **Il faut l’activer dans le tableau de bord Vercel** (Projet → Analytics → Enable). En attendant, le script renvoie une erreur 404 sans conséquence pour les visiteurs. |
| Sauvegarde | **Partiel** | Tout le code est versionné sur GitHub et Vercel conserve les déploiements précédents. Il faudra ajouter la sauvegarde des contenus du CMS une fois celui-ci choisi. |
| Nom de domaine, hébergement, accès remis à l’ASROC | **À décider** | Relier `asroc-cm.org` à Vercel et transférer la propriété du dépôt, du projet Vercel et du domaine à un compte de l’ASROC. |
| Formation, documentation, garantie | **À prévoir** | À chiffrer dans le devis, une fois le CMS choisi. |

## Contenus à fournir par l’ASROC

- Les liens des **réseaux sociaux** de l’ASROC (LinkedIn, Facebook…) pour la page Contact et le pied de page.
- Les **coordonnées complètes** : adresse postale, téléphone.
- La **gouvernance** : confirmation des instances selon les statuts et noms des responsables. La section actuelle présente une organisation type, signalée comme « à valider ».
- Les **chiffres clés de la filière** : production, capacités, emplois.
- Les **communiqués**, l’**agenda** et les **rapports ou notes de position** à publier. Ces rubriques affichent pour l’instant un message « aucun contenu pour le moment ».
- La confirmation du nom exact d’un membre : « SRM **Maya** & Cie » sur l’accueil, mais « SRM **Naya** & Cie » sur la page Membres.

Les actualités et documents déjà présents proviennent uniquement de sources publiques citées : Ecofinances, Actu Cameroun, Cameroon Tribune, le plan MINEPAT 2024 et la plaquette ASROC.

## Ajout : veille presse automatique (version WordPress)

Le thème recherche automatiquement les articles parlant de l’ASROC publiés ailleurs. Il les ajoute à la rubrique « Actualités et communiqués » en attente de validation par un responsable, conformément à l’exigence de validation des contenus. Voir `docs/wordpress.md`, section « Veille presse automatique ».
