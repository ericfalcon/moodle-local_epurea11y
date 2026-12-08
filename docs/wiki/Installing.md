# Installing

## Which package?

One version of the plugin per version of Moodle. Download from the [Moodle Marketplace](https://marketplace.moodle.com/plugins/local_epurea11y) the package of **your** version of Moodle:

| Moodle | Package |
|---|---|
| 4.5 (LTS) | `local_epurea11y-<version>-moodle405.zip` |
| 5.0 | `local_epurea11y-<version>-moodle500.zip` |
| 5.1 | `local_epurea11y-<version>-moodle501.zip` |
| 5.2 | `local_epurea11y-<version>-moodle502.zip` |
| 5.3 (LTS) | `local_epurea11y-<version>-moodle503.zip` |

When you upgrade Moodle to a new version, install the package of the plugin for that version at the same time: the version number of the plugin never goes back.

## Install

1. Site administration > Plugins > Install plugins, and drop the package; or unzip it in `local/` (Moodle 4.5 to 5.0) or `public/local/` (Moodle 5.1 and later): the folder of the plugin is `epurea11y`.
2. Site administration > Notifications, or `php admin/cli/upgrade.php`.

The plugin is active as soon as it is installed. Its settings: Site administration > Plugins > Local plugins > Épure accessibility – course guide.

## Capabilities

| Capability | To | Given to |
|---|---|---|
| `local/epurea11y:useguide` | see the guide of a course | editing teachers, managers |
| `local/epurea11y:confirm` | confirm a point of the guide | editing teachers, managers |
| `local/epurea11y:viewscores` | see the scores of all the courses | managers |

The accessibility statement and the theme colours are for site administrators only (with IOMAD, the statement of a company is for those who manage its appearance).
