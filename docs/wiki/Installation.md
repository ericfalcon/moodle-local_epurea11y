# Installation

## Quelle archive ?

Une version du plugin par version de Moodle. Téléchargez, sur le [Moodle Marketplace](https://marketplace.moodle.com/plugins/local_epurea11y), l'archive de **votre** version de Moodle :

| Moodle | Archive |
|---|---|
| 4.5 (LTS) | `local_epurea11y-<version>-moodle405.zip` |
| 5.0 | `local_epurea11y-<version>-moodle500.zip` |
| 5.1 | `local_epurea11y-<version>-moodle501.zip` |
| 5.2 | `local_epurea11y-<version>-moodle502.zip` |
| 5.3 (LTS) | `local_epurea11y-<version>-moodle503.zip` |

Quand vous mettez Moodle à jour vers une nouvelle version, installez l'archive du plugin de cette version en même temps : le numéro de version du plugin ne revient jamais en arrière.

## Installer

1. Administration du site > Plugins > Installer des plugins, et déposez l'archive ; ou décompressez-la dans `local/` (Moodle 4.5 à 5.0) ou `public/local/` (Moodle 5.1 et après) : le dossier du plugin est `epurea11y`.
2. Administration du site > Notifications, ou `php admin/cli/upgrade.php`.

Le plugin est actif dès l'installation. Ses réglages : Administration du site > Plugins > Plugins locaux > Épure accessibilité – guide des cours.

## Les droits

| Capacité | Pour | Donnée à |
|---|---|---|
| `local/epurea11y:useguide` | voir le guide d'un cours | enseignants éditeurs, gestionnaires |
| `local/epurea11y:confirm` | confirmer un point du guide | enseignants éditeurs, gestionnaires |
| `local/epurea11y:viewscores` | voir les scores de tous les cours | gestionnaires |

La déclaration d'accessibilité et les couleurs du thème sont réservées aux administrateurs du site (avec IOMAD, la déclaration d'une entreprise à ceux qui gèrent son apparence).
