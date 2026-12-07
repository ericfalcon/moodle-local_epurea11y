<!-- Marketplace listing: name « Épure accessibility – course guide, statement and colours for any theme »; short description « Accessibility for any Moodle theme: a course guide and a content checker for teachers, a guided accessibility statement, a file preview with a text version, and the colours of the theme checked against 4.5:1. » The search of the Marketplace finds the exact word only: « accessibility » and « accessible » are both written. Paid plugin (commission of the Marketplace); the code stays under the GNU GPL v3. -->

#### Accessibility for any Moodle theme

Épure accessibility brings the accessibility tools of the Épure theme to **any theme**: Boost, Boost Union, Moove, Pimenko, Classic or your own. You do not need to change your theme. It helps teachers make their courses accessible, helps administrators publish an accessibility statement, and checks the colours of the theme. It covers **Moodle 4.5 LTS to 5.3**, with one package for each version.

#### A guide « Accessibility of the course » for teachers

Each course gets its own guide, open from the « More » menu of the course and from a bar above the content in editing mode. The guide reads every part of the course and lists what to fix and what to confirm:

- an image without a text alternative, or a decorative image that is not marked as such;
- text that is too pale for its background (under 4.5:1);
- a link that says nothing (« click here », « read more »), or a bare address;
- skipped headings, a table without a header row, an embedded frame without a title;
- the language of a passage that is not given;
- an untagged PDF, an office document without a title or a table header, a SCORM or IMS package;
- an H5P content or a video without captions, and a quiz without extra time for the learners who need it.

Each point comes with its severity (blocking, serious, minor) and a plain explanation of the fix. Many fixes are made **right in the guide**: you write the missing text alternatives, mark decorative images, rename a section or an activity, or take away a colour that lacks contrast. Moodle cannot judge some points by itself, such as whether captions are accurate or instructions are clear. You confirm those with a tick, and the guide records who confirmed them and when.

The course gets a **score out of 100 %**, and each activity shows its points beside its name in editing mode. The confirmations are shared with the other teachers of the course and are kept in course backups and restores. Two capabilities control who uses the guide and who confirms.

#### A content checker while writing

When a teacher saves a page, a label, a forum post or any other text, the common mistakes are checked first. If there are any, a short dialogue lists them with their fix and offers two choices: fix them now or save anyway. The checker never flags what is right. A short link that is clear in its sentence, a decorative image or a layout table are accepted.

#### Scores and coverage for the accessibility leads

- **The accessibility score of each course**, recomputed in the background after every change and each week at night. The history runs week by week.
- The courses and categories with the lowest scores come first, so you know where to start. The report can be exported (CSV, Excel, ODS…).
- A check on the computing itself: courses read, courses waiting, and a warning when the cron does not run.
- **The coverage of the RGAA, the EN 301 549 and the WCAG 2.2**: for each criterion, who answers it on the platform (the theme, the plugin, the authors of the content or Moodle).
- A printable checklist « Making my courses accessible » for the teachers.

#### A guided accessibility statement

- **A wizard in five steps**, from a model: who publishes the statement, the audit, the compliance rate and status, the content that is not accessible and its exemptions, and the feedback and contact.
- It is published on a page of its own, ready to print. The statement lists the measures the plugin takes, so you do not write them yourself.
- **A mention at the foot of every page**, « Accessibility: partially compliant » for instance, with a link to the statement. This meets French law (RGAA) and the European directive on the accessibility of websites.
- Until a status is chosen, the statement says it is not yet published and no mention is shown.
- With IOMAD, **each company has its own statement**.

#### A preview of course files, with a text version

- The files of a course open in a window on the course page, so learners do not leave the course. They can move to the previous or the next file, open it in a new tab or download it. Everything works with the keyboard.
- **For Word, OpenDocument, PDF and spreadsheet files, a text version is shown**, with its headings, lists and tables. It is read on the server, so a screen reader, text to speech, a larger font or the learner's own colours can be used.
- The preview can be turned off with one setting.

#### The colours of the theme checked against 4.5:1

- A report lists every colour of the theme settings, including the colours written in its SCSS. It shows what each colour is used for and its contrast.
- When a colour falls under 4.5:1 (WCAG 1.4.3), the closest colour of the same hue that passes is suggested, with a button to copy it.
- **On the settings page of the theme, the contrast shows live** under each colour field while you choose it, with a « Use » button to apply the suggestion.
- It works with any theme that has colour settings: Boost, Boost Union, Moove, Classic and others.

#### Works alongside the Épure theme, without any loss of data

You can install the plugin and the Épure theme together and move from one to the other in either direction:

- At installation, the plugin copies the confirmations, the scores and the accessibility statement from the theme.
- While both are installed, they stay the same, field by field.
- Before the theme is uninstalled, the plugin takes this data back. When the plugin is uninstalled, it hands the data back to the theme.
- Only one of the two shows the statement and the file preview, never both.

#### Installation and requirements

- Moodle 4.5, 5.0, 5.1, 5.2 or 5.3: install the package made for your version.
- PHP 8.1 to 8.4; PostgreSQL, MariaDB or MySQL.
- No external service: no data leaves your site. The documents are read on your server, and the plugin implements the Privacy API.
- Settings are under *Site administration > Plugins > Local plugins > Épure accessibility*. The colour report is under *Appearance*, and the scores are under *Reports*.
- English and French included.

#### Tested

Automated tests (PHPUnit and Behat, with automatic accessibility checks of the plugin's own pages) run on every supported version of Moodle and PHP, on the three databases, and with the Boost, Boost Union, Moove, Pimenko and Classic themes.
