<!-- Fiche du Marketplace : nom « Épure accessibility – course guide, statement and colours for any theme » ; description courte (en anglais, comme la recherche) « Accessibility for any Moodle theme: a course guide and a content checker for teachers, a guided accessibility statement, a file preview with a text version, and the colours of the theme checked against 4.5:1. » La recherche du Marketplace ne trouve que le mot exact : « accessibility » et « accessible » sont écrits tous les deux. Plugin payant (commission du Marketplace) ; le code reste sous GNU GPL v3. -->

Les fonctions d'**accessibilité** (accessibility) du thème Épure, en plugin local : elles marchent avec **n'importe quel thème**, Boost, Boost Union, Moove, Pimenko, Classic ou le vôtre. Pour **Moodle 4.5 LTS à 5.3**, une version par version de Moodle. Rendez vos cours, vos fichiers et votre plateforme plus accessibles, sans changer de thème.

### Un guide « Accessibilité du cours » pour les enseignants

- Pour chaque cours, ce qu'il faut corriger et ce qu'il faut confirmer : image sans alternative, texte trop pâle, lien qui ne dit rien, titres sautés, langue d'un passage, PDF non balisé, document bureautique, paquet SCORM ou IMS, contenu H5P, vidéo sans sous-titres…
- Chaque erreur avec sa gravité et sa correction, un score sur 100 % ; les points que Moodle ne peut pas deviner se confirment d'une case, avec qui l'a fait.
- Depuis le menu « Plus » du cours et depuis la barre du mode édition, à côté du nom de chaque activité.
- Deux capacités : qui utilise le guide, qui confirme. Les confirmations sont sauvegardées et restaurées avec le cours.

### Un vérificateur de contenu pendant la saisie

Avant l'enregistrement d'une page, d'un texte ou d'une activité, les erreurs courantes sont signalées avec leur correction, jamais ce qui est juste.

### Une déclaration d'accessibilité guidée

- Remplie pas à pas à partir d'un modèle : qui publie, l'audit, le taux et l'état de conformité, les dérogations, le contact.
- Publiée sur une page propre, avec une mention (« Accessibilité : partiellement conforme ») et un lien en pied de chaque page.
- Avec IOMAD, une déclaration par entreprise.

### Un aperçu des fichiers avec version texte

- Les fichiers d'un cours s'ouvrent dans une fenêtre sans quitter le cours, avec le fichier précédent et suivant.
- Le texte des documents Word, OpenDocument, PDF et tableur est affiché à côté, lu sur le serveur : pour un lecteur d'écran ou une synthèse vocale.
- Désactivable en un réglage.

### Les couleurs du thème vérifiées

- Les couleurs des réglages du thème, et celles du SCSS qui y est écrit, avec leur contraste.
- Sous 4,5:1 (WCAG 1.4.3, RGAA 3.2), la couleur de même teinte la plus proche qui atteint 4,5:1 est suggérée, à copier.
- Sur la page des réglages du thème, le contraste est indiqué pendant le choix de la couleur, avec un bouton pour utiliser la suggestion.

### Pour la direction et les référents accessibilité

- Le score d'accessibilité de chaque cours et son historique semaine après semaine, les cours et catégories à reprendre en priorité, un export.
- La couverture du RGAA, de l'EN 301 549 et des WCAG, et la liste de contrôle d'un cours, à imprimer.

### Avec le thème Épure, sans perte de données

Installé à côté d'Épure, le plugin garde les mêmes données (confirmations, scores, déclaration) dans ses propres tables, recopiées dans les deux sens, à l'installation comme à la désinstallation de l'un ou de l'autre. Un seul des deux affiche le guide, la déclaration et l'aperçu : jamais en double.

### Compatibilité

Moodle 4.5 à 5.3, PHP 8.1 à 8.4, PostgreSQL, MariaDB et MySQL, testés en intégration continue avec Boost, Boost Union, Moove, Pimenko et Classic, et avec Épure installé à côté. API de confidentialité ; aucun traceur, aucun service extérieur. Code sous GNU GPL v3.

Un outil automatique ne remplace pas un audit manuel. Épure est indépendant, sans lien avec Moodle HQ ni IOMAD. Documentation : <https://github.com/ericfalcon/moodle-local_epurea11y>
