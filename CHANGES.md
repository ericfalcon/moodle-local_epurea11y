# Changes

## 1.59.9 (2026-12-24)

- With IOMAD, the scores of accessibility are shown by company: a user who belongs to companies (a company manager…)
  sees the courses of their companies only, without the column of the company, whatever capabilities they were given,
  even on the whole site; the whole platform is for the administrators of the site and for those who see all the
  companies without belonging to one. The download follows. Tested on IOMAD 4.5 to 5.2 by the continuous integration.
- The same number as Épure 1.59.9, whose changes do not touch the guide.

## 1.59.8 (2026-12-24)

- The corrections that the guide « Accessibility of the course » writes into the course (text alternatives, frames,
  tables, links, titles, colours, lists) are written as a change made by hand: the time of the change of the activity,
  section, book chapter or course is updated, the page and the book get a new revision, and Moodle's events of a change
  are triggered (course_updated, course_section_updated, course_module_updated, chapter_updated), so that the logs, the
  caches and the Moodle app see them. As Épure 1.59.8.
- The port of the guide from the theme is checked by the continuous integration: the plugin may differ from the theme
  only as tools/divergences.txt declares, and a warning says when the theme has gone further than the last port.

## 1.59.7 (2026-12-23)

- The plugin now takes the number of the version of the theme Épure whose guide « Accessibility of the course » it
  carries: 1.59.7, as Épure 1.59.7.
- The scores of accessibility: the courses with the lowest scores show their short name before their name, and the
  path of their category (« Campus Albi / Bloc 2 »); the categories, their path. With IOMAD, a column gives the company
  of each course and of each category. The download has the short name too, and the company with IOMAD. The names with
  « & » no longer show « &amp; » in the list of the categories.
- The guide « Accessibility of the course »: the three choices to mark a table (header, layout, as it is) are 24 pixels
  wide (WCAG 2.5.8), and its bar « Save » and « Cancel » stays within the screen of a phone (it went 8 pixels past it).
- With the dark mode of Boost (Moodle 5.2 and later), the pages of the plugin take the colours of the mode: their muted
  texts and their cards were made for a light page (WCAG 1.4.3).
- The tables of the scores that scroll sideways on a phone take the focus, named by their heading (WCAG 2.1.1).
- The address of the statement in the settings goes to the line on a phone (WCAG 1.4.10), and the link to the statement
  in the footer is 24 pixels high (WCAG 2.5.8).

## 1.0.2 (2026-12-07)

- Published for each version of Moodle, 4.5 to 5.3, with a version number of its own, rising with the version of
  Moodle. No change in the code.

## 1.0.1 (2026-12-07)

- The previous and next buttons of the file preview show their action above the name of the file with every theme:
  with Boost, both were written on one line (« PreviousHand hygiene protocol »).

## 1.0.0 (2026-12-07)

- First version: the guide « Accessibilité du cours » of the theme Épure as a local plugin, usable with any theme.
- The content checker of the editors (alternatives, contrasts, languages, links, documents, SCORM packages).
- The scores of accessibility of the courses, their history, and the coverage of the RGAA, of the EN 301 549 and of
  the WCAG, with the checklist of a course.
- The accessibility statement, filled in step by step from a model, with its mention and a link at the foot of every
  page (one statement per company with IOMAD).
- The preview of the files of a course, with the text version of Word, OpenDocument, PDF and spreadsheet documents.
- The colours of the theme checked against a contrast of 4.5:1, with the closest colour that reaches it suggested, in a
  report and live on the settings page of the theme.
- Moves to and from the theme Épure without any loss: the confirmations and the scores are copied from the theme at the
  installation, kept the same while both are installed, taken back before the theme is uninstalled, and given to the
  theme when the plugin is uninstalled. The accessibility statement too, field by field. Only one of the theme and the
  plugin shows the statement and the preview.
