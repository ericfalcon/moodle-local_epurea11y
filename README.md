# Épure accessibility – course guide (local_epurea11y)

[Version française](README.fr.md)

The guide « Accessibility of the course » of the theme [Épure](https://github.com/ericfalcon/moodle-theme_epure), as a
local plugin: it works with any theme (Boost, Classic, a theme of your own…).

Available on the [Moodle Marketplace](https://marketplace.moodle.com/plugins/local_epurea11y).

## Features

- **Course guide**: for each course, the points of accessibility to check (subtitles of a video, accessible documents,
  contrasts, languages…), those Moodle detects and those the teacher confirms. Reached from the « More » menu of the
  course and from the bar of the editing mode.
- **Content checker of the editors**: while a resource or an activity is written, the problems of its content (image
  without a text alternative, text of low contrast, vague link, untagged PDF, SCORM package…), with their fix.
- **Scores and coverage**: the accessibility score of each course and its history (Site administration > Reports), the
  coverage of the RGAA, of the EN 301 549 and of the WCAG, and the checklist of a course.
- **Accessibility statement**: filled in step by step (Site administration > Plugins > Local plugins > Accessibility
  statement), from a model, published at `/local/epurea11y/statement.php`, with its mention (« Accessibility: partially
  compliant ») and a link at the foot of every page. With IOMAD, a statement for each company.
- **Preview of the files**: the files of the resources of a course open in a window on the page of the course, with the
  previous and next files; the text of a Word, OpenDocument, PDF or spreadsheet document is shown beside it (text
  version), read on the server. Can be turned off (setting « Preview of the files »).
- **Colours of the theme**: the colours chosen in the settings of the theme of the site (or of any theme installed), and
  in the SCSS written in them, with their contrast (Site administration > Appearance > Themes > Colours of the theme).
  Under 4.5:1 (WCAG 1.4.3), the closest colour of the same hue that reaches it is suggested, to copy. On the settings
  page of a theme, the contrast of each colour is told as it is chosen, with a button to use the suggestion; nothing is
  changed until the settings are saved. What a colour is used for is guessed from its name: text (on the background of
  the same name, else on white), background (under a white or a dark text), or brand (links and buttons, on white).

## Requirements

One version of the plugin per version of Moodle, each on its branch and in its release:

| Moodle | Branch              | Archive                                   |
|--------|---------------------|-------------------------------------------|
| 4.5    | `MOODLE_405_STABLE` | `local_epurea11y-<version>-moodle405.zip` |
| 5.0    | `MOODLE_500_STABLE` | `local_epurea11y-<version>-moodle500.zip` |
| 5.1    | `MOODLE_501_STABLE` | `local_epurea11y-<version>-moodle501.zip` |
| 5.2    | `MOODLE_502_STABLE` | `local_epurea11y-<version>-moodle502.zip` |
| 5.3    | `MOODLE_503_STABLE` | `local_epurea11y-<version>-moodle503.zip` |

`main` is the branch of development, tested on Moodle 5.3; each version is tested on its own branch. A fix is released on every branch with the same version
number, so that moving to the next version of Moodle, with the archive made for it, never goes back.

## Installation

1. Unzip the archive into `local/`: the directory of the plugin is `local/epurea11y`.
2. Run the upgrade (Site administration > Notifications, or `php admin/cli/upgrade.php`).
3. The guide is on as soon as it is installed (Site administration > Plugins > Local plugins > Épure accessibility –
   course guide).

Capabilities: `local/epurea11y:useguide` (see the guide) and `local/epurea11y:confirm` (confirm a point), given to
editing teachers; `local/epurea11y:viewscores` (the scores of all the courses), given to managers.
With IOMAD, a user who belongs to companies sees the scores of the courses of their companies only, whatever their
capabilities; the whole platform, with the company of each course, is for the administrators of the site and for those
who see all the companies (`block/iomad_company_admin:company_view_all`) without belonging to one.

The checklist and the coverage pages hold nothing of the site and are open to all, to be given in a training or to
auditors; they ask to log in when the site forces it (`forcelogin`).

## With the theme Épure, without any loss of data

The plugin and the theme keep the same data (the points confirmed and the scores), each in its own tables, copied from
one to the other. This is the only place where the plugin writes into the tables of another plugin
(`theme_epure_a11ycheck` and `theme_epure_a11yscore`), and only when the theme is installed:

- **Épure was used, the plugin is installed**: the data of the theme is copied into the plugin at its installation.
  While the guide of the theme is on, it is the one shown; the plugin keeps an up-to-date copy (at each change of the
  setting, and every hour).
- **Épure is uninstalled**: its last data is taken by the plugin just before Moodle drops its tables (from the
  administration or from the command line).
- **The plugin was used, Épure is installed**: the data of the plugin is given to the theme as soon as it is installed.
- **The plugin is uninstalled, Épure stays**: the data of the plugin is given to the theme before its tables are
  dropped.
- Turning from the guide of the theme to the guide of the plugin (or back) merges first what was done on each side.

The accessibility statement follows the same rules: the plugin keeps it in its own table (`local_epurea11y_statement`),
copied both ways with the settings of the theme, field by field (what changed on one side only is taken; a field changed
on both sides keeps the value of the one that shows the statement: the theme when Épure is the theme of the site), at
the installation and the uninstallation of either, at each change, and every hour.

Only one of them shows the statement, its mention and the preview: on a page drawn by Épure, the theme; with any other
theme, the plugin. Never both.

The points confirmed are backed up and restored with the course. The scores are not: they are computed again from the
content of the course restored.

## Privacy

The plugin stores, for each point confirmed, the user who confirmed it (Privacy API: export and deletion). The scores
of the courses hold no personal data, nor does the accessibility statement. The text of the documents read for the
preview is kept in the cache of Moodle, by the content of the file, never with the user who read it.

## Porting the changes of Épure

The plugin follows the guide of the theme: every day, the workflow « Port from Épure » takes the changes made in the
theme since the commit of `tools/theme_epure.ref` (`tools/port_from_theme.py`, a three-way merge), builds the
JavaScript and the styles again, and opens a pull request on each branch with the report of the changes. The conflicts
(where the plugin adapted the code of the theme) are listed there, to settle by hand.

The names of the theme are carried as the plugin names them (component, tables, capabilities, addresses, settings:
`FILES`, `SETTINGS` and `RENAMES` in `tools/port_from_theme.py`). What the plugin changes on purpose is declared in
`tools/divergences.txt`, and the CI job « Parity with the theme Épure » (`tools/parity.py`) fails when the plugin
differs from the theme otherwise: a name forgotten in a port, or a change of the theme lost. A difference on purpose is
declared with `python3 tools/parity.py <checkout of the theme> --update`, which the pull request shows.

For these pull requests to run the tests, add to the repository a secret `PORT_TOKEN` (a fine-grained token of this
repository, with Contents and Pull requests in read and write, and Contents in read on moodle-theme_epure).

## Releasing

1. On each branch `MOODLE_xxx_STABLE`: `version.php` (`version` and `release`) and a section `## <release>` in
   `CHANGES.md`.
2. Push the tag `v<release>-moodle<xxx>` (for example `v1.0.0-moodle405`) on the branch, or run the workflow « Release »
   on the branch: the archive and the GitHub release are created.

## Tests

The workflow « Moodle plugin CI » checks the code (phpcs, phpdoc, mustache, grunt) and runs PHPUnit and Behat on each
supported version of Moodle, with PostgreSQL, MariaDB and MySQL, with the theme Épure installed beside the plugin,
and with Boost (the theme of Moodle), Boost Union, Moove, Pimenko and Classic as the theme of the site
(Classic from Moodle up to 5.2, from its plugin of Moodle HQ for 5.3).

To spare the minutes of GitHub Actions, a push to a branch `MOODLE_xxx_STABLE` runs one quick job (PostgreSQL, Boost).
All the jobs of the branch (`.github/ci-matrix.yml`) run when the workflow is run by hand (Actions > Moodle plugin CI >
Run workflow), on a pull request, and before each release: the workflow « Release » publishes nothing if one fails.

## Documentation

The pages of the wiki are written in `docs/wiki` and published by the workflow « Wiki ». When the repository is private,
its wiki cannot be read by the users of the plugin: set the variable `DOCS_REPO` (a public repository, for instance
`ericfalcon/epurea11y-docs`, with its wiki turned on and a first page created) and the secret `DOCS_TOKEN` (a
fine-grained token of that repository, with Contents in read and write): the pages are copied to its folder `wiki/`,
and its own workflow « Wiki » publishes them to its wiki, without spending the minutes of this repository. They can
also be changed there directly (`ericfalcon/epurea11y-docs`, folder `wiki/`): copy the change back to `docs/wiki`, or
the next run of this workflow takes it away.

## Licence

GNU GPL v3 or later (see `LICENSE`), as every Moodle plugin. © 2026 Eric Falcon.
