<!-- Fiche du Marketplace : nom « Épure accessibility – course guide, statement and colours for any theme » ; description courte (en anglais, comme la recherche) « Accessibility for any Moodle theme: a course guide and a content checker for teachers, a guided accessibility statement, a file preview with a text version, and the colours of the theme checked against 4.5:1. » La recherche du Marketplace ne trouve que le mot exact : « accessibility » et « accessible » sont écrits tous les deux. Plugin payant (commission du Marketplace) ; le code reste sous GNU GPL v3. -->

#### L'accessibilité pour tous les thèmes Moodle

Épure accessibilité apporte les outils d'accessibilité du thème Épure à **n'importe quel thème** : Boost, Boost Union, Moove, Pimenko, Classic ou le vôtre, sans en changer. Il aide les enseignants à rendre leurs cours accessibles, les administrateurs à publier la déclaration d'accessibilité, et il vérifie les couleurs du thème. Il couvre **Moodle 4.5 LTS à 5.3**, avec un paquet par version.

#### Un guide « Accessibilité du cours » pour les enseignants

Chaque cours a son guide, ouvert depuis le menu « Plus » du cours et depuis un bandeau au-dessus du contenu en mode édition. Le guide lit chaque partie du cours et liste ce qu'il faut corriger et ce qu'il faut confirmer :

- une image sans alternative textuelle, ou une image décorative qui n'est pas indiquée comme telle ;
- un texte trop pâle sur son fond (contraste sous 4,5:1) ;
- un lien qui ne dit rien (« cliquez ici », « en savoir plus ») ou une adresse brute ;
- des niveaux de titres sautés, un tableau sans ligne d'en-tête, un cadre intégré sans titre ;
- la langue d'un passage qui n'est pas indiquée ;
- un PDF non balisé, un document bureautique sans titre ou sans en-tête de tableau, un paquet SCORM ou IMS ;
- un contenu H5P ou une vidéo sans sous-titres, un test sans temps supplémentaire pour ceux qui en ont besoin.

Chaque point a sa gravité (bloquant, important, mineur) et une explication simple de la correction. Beaucoup de corrections se font **directement dans le guide** : écrire les alternatives manquantes, indiquer les images décoratives, renommer une section ou une activité, retirer une couleur mal contrastée. Moodle ne peut pas juger seul certains points, comme la justesse des sous-titres ou la clarté des consignes. On les confirme d'une case à cocher, et le guide garde qui les a confirmés et quand.

Le cours reçoit un **score sur 100 %**, et chaque activité affiche ses points à côté de son nom en mode édition. Les confirmations sont partagées avec les autres enseignants du cours, et elles sont conservées dans les sauvegardes et restaurations du cours. Deux capacités règlent qui utilise le guide et qui confirme.

#### Un vérificateur de contenu pendant la rédaction

Quand un enseignant enregistre une page, une étiquette, un message de forum ou tout autre texte, les erreurs courantes sont d'abord vérifiées. S'il y en a, une courte fenêtre les liste avec leur correction et propose de corriger ou d'enregistrer quand même. Le vérificateur ne signale jamais ce qui est correct : un lien court clair dans sa phrase, une image décorative ou un tableau de mise en page sont acceptés.

#### Scores et couverture pour les référents accessibilité

- **Le score d'accessibilité de chaque cours**, recalculé en arrière-plan après chaque modification et chaque semaine la nuit, avec son historique semaine par semaine.
- Les cours et les catégories aux scores les plus bas viennent en premier, pour savoir par où commencer. Le rapport s'exporte (CSV, Excel, ODS…).
- Un contrôle du calcul lui-même : cours lus, cours en attente, et une alerte quand le cron ne tourne pas.
- **La couverture du RGAA, de l'EN 301 549 et des WCAG 2.2** : pour chaque critère, qui y répond sur la plateforme (le thème, le plugin, les auteurs des contenus ou Moodle).
- Un mémo à imprimer « Rendre mes cours accessibles » pour les enseignants.

#### Une déclaration d'accessibilité guidée

- **Un assistant en cinq étapes**, à partir d'un modèle : qui publie la déclaration, l'audit, le taux et l'état de conformité, les contenus non accessibles et leurs dérogations, le retour d'information et le contact.
- Elle est publiée sur sa propre page, prête à imprimer. La déclaration liste les mesures prises par le plugin, que vous n'avez donc pas à rédiger.
- **Une mention en pied de chaque page**, par exemple « Accessibilité : partiellement conforme », avec un lien vers la déclaration, comme le demandent la loi française (RGAA) et la directive européenne sur l'accessibilité des sites web.
- Tant qu'aucun état n'est choisi, la déclaration indique qu'elle n'est pas encore publiée et aucune mention n'est affichée.
- Avec IOMAD, **chaque entreprise a sa propre déclaration**.

#### Un aperçu des fichiers des cours, avec une version texte

- Les fichiers d'un cours s'ouvrent dans une fenêtre sur la page du cours, sans quitter le cours. On peut passer au fichier précédent ou suivant, ouvrir le fichier dans un nouvel onglet ou le télécharger. Tout fonctionne au clavier.
- **Pour les documents Word, OpenDocument, PDF et tableurs, une version texte est affichée**, avec ses titres, listes et tableaux. Elle est lue sur le serveur, pour un lecteur d'écran, la synthèse vocale, une police agrandie ou les couleurs choisies par l'apprenant.
- L'aperçu se désactive par un réglage.

#### Les couleurs du thème vérifiées à 4,5:1

- Un rapport liste chaque couleur des réglages du thème, y compris celles écrites dans son SCSS, avec son usage et son contraste.
- Quand une couleur est sous 4,5:1 (WCAG 1.4.3), la couleur la plus proche de même teinte qui atteint ce seuil est proposée, avec un bouton pour la copier.
- **Sur la page des réglages du thème, le contraste s'affiche en direct** sous chaque champ de couleur pendant qu'on la choisit, avec un bouton « Utiliser » pour appliquer la suggestion.
- Cela fonctionne avec tout thème qui a des réglages de couleur : Boost, Boost Union, Moove, Classic et d'autres.

#### Compatible avec le thème Épure, sans perte de données

Le plugin et le thème Épure peuvent être installés ensemble, et on passe de l'un à l'autre dans les deux sens :

- À l'installation, le plugin copie les confirmations, les scores et la déclaration d'accessibilité depuis le thème.
- Tant que les deux sont installés, ils restent identiques, champ par champ.
- Avant la désinstallation du thème, le plugin reprend ces données. À la désinstallation du plugin, il les rend au thème.
- Un seul des deux affiche la déclaration et l'aperçu des fichiers, jamais les deux.

#### Installation et prérequis

- Moodle 4.5, 5.0, 5.1, 5.2 ou 5.3 : installez le paquet de votre version.
- PHP 8.1 à 8.4 ; PostgreSQL, MariaDB ou MySQL.
- Aucun service externe : aucune donnée ne quitte votre site. Les documents sont lus sur votre serveur, et le plugin implémente l'API Privacy.
- Les réglages sont dans *Administration du site > Plugins > Plugins locaux > Épure accessibilité*. Le rapport des couleurs est dans *Présentation*, et les scores sont dans *Rapports*.
- Français et anglais inclus.

#### Testé

Des tests automatiques (PHPUnit et Behat, avec un contrôle automatique de l'accessibilité des pages du plugin) passent sur chaque version de Moodle et de PHP prise en charge, sur les trois bases de données, et avec les thèmes Boost, Boost Union, Moove, Pimenko et Classic.
