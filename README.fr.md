# Épure accessibilité – guide des cours (local_epurea11y)

[English version](README.md)


Le guide « Accessibilité du cours » du thème [Épure](https://github.com/ericfalcon/moodle-theme_epure), en plugin local :
il fonctionne avec n'importe quel thème (Boost, Classic, un thème maison…).

En vente sur le [Moodle Marketplace](https://marketplace.moodle.com/plugins/local_epurea11y).

## Fonctions

- **Guide du cours** : pour chaque cours, les points d'accessibilité à vérifier (sous-titres d'une vidéo, document
  accessible, contrastes, langues…), ceux que Moodle détecte et ceux que l'enseignant confirme. Accessible depuis le menu
  « Plus » du cours et depuis la barre du mode édition.
- **Vérificateur des éditeurs** : pendant la saisie d'une ressource ou d'une activité, les problèmes du contenu
  (image sans alternative, texte peu contrasté, lien vague, PDF non balisé, paquet SCORM…), avec leur correction.
- **Scores et couverture** : le score d'accessibilité de chaque cours et son historique (Administration du site >
  Rapports), la couverture du RGAA, de l'EN 301 549 et des WCAG, et la liste de contrôle d'un cours.
- **Déclaration d'accessibilité** : remplie étape par étape (Administration du site > Plugins > Plugins locaux >
  Déclaration d'accessibilité), à partir d'un modèle, publiée à `/local/epurea11y/statement.php`, avec sa mention
  (« Accessibilité : partiellement conforme ») et un lien en pied de chaque page. Avec IOMAD, une déclaration par
  entreprise.
- **Aperçu des fichiers** : les fichiers des ressources d'un cours s'ouvrent dans une fenêtre sur la page du cours, avec
  les fichiers précédent et suivant ; le texte d'un document Word, OpenDocument, PDF ou tableur est affiché à côté
  (version texte), lu sur le serveur. Désactivable (réglage « Aperçu des fichiers »).
- **Couleurs du thème** : les couleurs choisies dans les réglages du thème du site (ou de tout thème installé), et dans
  le SCSS qui y est écrit, avec leur contraste (Administration du site > Présentation > Thèmes > Couleurs du thème).
  Sous 4,5:1 (WCAG 1.4.3), la couleur de même teinte la plus proche qui l'atteint est suggérée, à copier. Sur la page
  des réglages d'un thème, le contraste de chaque couleur est indiqué pendant sa saisie, avec un bouton pour utiliser la
  suggestion ; rien ne change avant l'enregistrement des réglages. L'usage d'une couleur est déduit de son nom : texte
  (sur le fond du même nom, sinon sur blanc), fond (sous un texte blanc ou foncé) ou marque (liens et boutons, sur blanc).

## Versions de Moodle

Une version du plugin par version de Moodle, chacune sur sa branche et dans sa release :

| Moodle | Branche              | Archive                                 |
|--------|----------------------|-----------------------------------------|
| 4.5    | `MOODLE_405_STABLE`  | `local_epurea11y-<version>-moodle405.zip` |
| 5.0    | `MOODLE_500_STABLE`  | `local_epurea11y-<version>-moodle500.zip` |
| 5.1    | `MOODLE_501_STABLE`  | `local_epurea11y-<version>-moodle501.zip` |
| 5.2    | `MOODLE_502_STABLE`  | `local_epurea11y-<version>-moodle502.zip` |
| 5.3    | `MOODLE_503_STABLE`  | `local_epurea11y-<version>-moodle503.zip` |

`main` est la branche de développement, testée sur Moodle 5.3 ; chaque version est testée sur sa branche. Une correction est publiée sur toutes les
branches avec le même numéro de version : passer d'une version de Moodle à la suivante, avec l'archive du plugin qui lui
correspond, ne revient jamais en arrière.

## Installation

1. Décompresser l'archive dans `local/` : le dossier du plugin est `local/epurea11y`.
2. Lancer la mise à jour (Administration du site > Notifications, ou `php admin/cli/upgrade.php`).
3. Le guide est actif dès l'installation (Administration du site > Plugins > Plugins locaux > Épure accessibilité – guide des cours).

Les droits : `local/epurea11y:useguide` (voir le guide), `local/epurea11y:confirm` (confirmer un point), donnés aux
enseignants éditeurs ; `local/epurea11y:viewscores` (les scores de tous les cours), donné aux gestionnaires.
Avec IOMAD, un utilisateur rattaché à des entreprises ne voit que les scores des cours de ses entreprises, quels que
soient ses droits ; toute la plateforme, avec l'entreprise de chaque cours, est réservée aux administrateurs du site et à
ceux qui voient toutes les entreprises (`block/iomad_company_admin:company_view_all`) sans être rattachés à l'une d'elles.

## Avec le thème Épure, sans perte de données

Le plugin et le thème gardent les mêmes données (les points confirmés et les scores) dans leurs propres tables, recopiées
de l'une à l'autre :

- **Épure était utilisé, le plugin est installé** : les données du thème sont copiées dans le plugin à l'installation.
  Tant que le guide du thème est actif, c'est lui qui est affiché ; le plugin garde une copie à jour (à chaque
  changement du réglage, et toutes les heures).
- **Épure est désinstallé** : les dernières données du thème sont reprises par le plugin juste avant que Moodle
  supprime ses tables (désinstallation depuis l'administration ou en ligne de commande).
- **Le plugin était utilisé, Épure est installé** : les données du plugin sont données au thème dès son installation.
- **Le plugin est désinstallé, Épure reste** : les données du plugin sont données au thème avant la suppression des
  tables du plugin.
- Passer du guide du thème à celui du plugin (ou l'inverse) en changeant le réglage du thème fusionne d'abord ce qui a
  été fait de chaque côté.

La déclaration d'accessibilité suit les mêmes règles : le plugin la garde dans sa propre table
(`local_epurea11y_statement`), recopiée dans les deux sens avec les réglages du thème, champ par champ (ce qui n'a
changé que d'un côté est repris ; un champ changé des deux côtés garde la valeur de celui qui affiche la déclaration :
le thème quand Épure est le thème du site), à l'installation et à la désinstallation de l'un ou de l'autre, à chaque
modification, et toutes les heures.

Un seul des deux affiche la déclaration, sa mention et l'aperçu : sur une page dessinée par Épure, le thème ; avec tout
autre thème, le plugin. Jamais les deux.

Les points confirmés sont sauvegardés et restaurés avec le cours. Les scores ne le sont pas : ils sont recalculés à
partir du contenu du cours restauré.

## Report des évolutions d'Épure

Le plugin suit le guide du thème : chaque jour, le workflow « Port from Épure » reprend les changements faits dans le
thème depuis le commit de `tools/theme_epure.ref` (`tools/port_from_theme.py`, fusion à trois voies), reconstruit le
JavaScript et les styles, et ouvre une pull request sur chaque branche avec le rapport des changements. Les conflits
(là où le plugin a adapté le code du thème) y sont signalés, à régler à la main.

Les noms du thème sont traduits comme le plugin les nomme (composant, tables, capacités, adresses, réglages : `FILES`,
`SETTINGS` et `RENAMES` dans `tools/port_from_theme.py`). Ce que le plugin change volontairement est déclaré dans
`tools/divergences.txt`, et le job de CI « Parity with the theme Épure » (`tools/parity.py`) échoue quand le plugin
diffère du thème autrement : un nom oublié dans un report, ou un changement du thème perdu. Une différence voulue se
déclare avec `python3 tools/parity.py <copie du thème> --update`, que la pull request montre.

Pour que ces pull requests lancent les tests, ajouter au dépôt un secret `PORT_TOKEN` (jeton à accès fin sur ce dépôt :
Contents et Pull requests en lecture et écriture ; et Contents en lecture sur moodle-theme_epure).

## Publier une version

1. Sur chaque branche `MOODLE_xxx_STABLE` : `version.php` (`version` et `release`) et une section `## <release>` dans
   `CHANGES.md`.
2. Pousser le tag `v<release>-moodle<xxx>` (par exemple `v1.0.0-moodle405`) sur la branche, ou lancer le workflow
   « Release » sur la branche : l'archive et la release GitHub sont créées.

## Tests

Le workflow « Moodle plugin CI » vérifie le code (phpcs, phpdoc, mustache, grunt) et lance PHPUnit et Behat sur chaque
version de Moodle supportée, avec PostgreSQL, MariaDB et MySQL, avec le thème Épure installé à côté, et avec Boost
(le thème de Moodle), Boost Union, Moove, Pimenko et Classic comme thème du site (Classic de Moodle jusqu'à 5.2, son plugin de
Moodle HQ pour 5.3).

Pour économiser les minutes de GitHub Actions, un push sur une branche `MOODLE_xxx_STABLE` lance un seul job rapide
(PostgreSQL, Boost). Tous les jobs de la branche (`.github/ci-matrix.yml`) tournent quand le workflow est lancé à la main
(Actions > Moodle plugin CI > Run workflow), sur une pull request, et avant chaque version : le workflow « Release » ne
publie rien si l'un d'eux échoue.

## Documentation

Les pages du wiki sont écrites dans `docs/wiki` et publiées par le workflow « Wiki ». Quand le dépôt est privé, son wiki
n'est pas lisible par les utilisateurs du plugin : définir la variable `DOCS_REPO` (un dépôt public, par exemple
`ericfalcon/epurea11y-docs`, avec son wiki activé et une première page créée) et le secret `DOCS_TOKEN` (jeton à accès
fin sur ce dépôt : Contents en lecture et écriture) : les pages sont copiées dans son dossier `wiki/`, et son propre
workflow « Wiki » les publie dans son wiki, sans dépenser les minutes de ce dépôt. On peut aussi les modifier
directement là-bas (`ericfalcon/epurea11y-docs`, dossier `wiki/`) : reporter alors la modification dans `docs/wiki`,
sinon le prochain passage de ce workflow l'efface.

## Licence

GNU GPL v3 ou ultérieure (voir `LICENSE`), comme tout plugin Moodle. © 2026 Eric Falcon.
