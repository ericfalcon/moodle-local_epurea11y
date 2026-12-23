#!/usr/bin/env python3
"""Carries the changes of the guide « Accessibility of the course » made in the theme Épure into the plugin.

The plugin was made from the theme at the commit written in tools/theme_epure.ref. This script takes what changed in the
files of the guide in the theme since that commit, renames it as the plugin names it (namespace, component, tables,
capabilities, addresses), and merges it into the files of the plugin (a three-way merge, as git does): the changes made
for the plugin are kept; where both changed the same lines, the file gets conflict markers, listed in the report.
The strings of the guide are updated, added and removed; styles.css is built again; tools/theme_epure.ref moves on.

Usage: tools/port_from_theme.py <checkout of moodle-theme_epure with its history> [report file]
Exit status: 0 nothing to carry, 1 changes carried, 2 changes carried with conflicts.
"""
import os
import re
import shutil
import subprocess
import sys

THEME = os.path.abspath(sys.argv[1]) if len(sys.argv) > 1 else None
REPORT = sys.argv[2] if len(sys.argv) > 2 else None
PLUGIN = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
REF = os.path.join(PLUGIN, 'tools', 'theme_epure.ref')

# The files of the guide in the theme, and where they are in the plugin.
FILES = {
    'courseaccessibility.php': 'index.php',
    'checklist.php': 'checklist.php',
    'coverage.php': 'coverage.php',
    'a11yscores_download.php': 'scores_download.php',
    'amd/src/content_check.js': 'amd/src/content_check.js',
    'amd/src/course_accessibility.js': 'amd/src/course_accessibility.js',
    'templates/course_accessibility.mustache': 'templates/course_accessibility.mustache',
    'templates/checklist.mustache': 'templates/checklist.mustache',
    'templates/coverage.mustache': 'templates/coverage.mustache',
    'data/rgaa.json': 'data/rgaa.json',
    # The accessibility statement and the preview of the files.
    'accessibility.php': 'statement.php',
    'a11ystatement.php': 'statement_edit.php',
    'classes/form/a11y_statement_form.php': 'classes/form/a11y_statement_form.php',
    'classes/external/document_text.php': 'classes/external/document_text.php',
    'classes/external/view_resource.php': 'classes/external/view_resource.php',
    'amd/src/file_preview.js': 'amd/src/file_preview.js',
    'amd/src/resource_text.js': 'amd/src/resource_text.js',
}
for name in ('accessibility_statement', 'a11y_mention', 'file_preview', 'resource_text', 'document_text'):
    FILES['templates/%s.mustache' % name] = 'templates/%s.mustache' % name
for name in ('course_accessibility', 'content_alt', 'content_fix', 'content_colours', 'content_language',
             'content_sources', 'document_check', 'document_style', 'scorm_check', 'accessibility_scores',
             'accessibility_coverage', 'accessibility_grid', 'task/compute_accessibility_scores',
             'task/refresh_accessibility_score', 'accessibility_statement', 'iomad', 'file_preview', 'document_text'):
    FILES['classes/%s.php' % name] = 'classes/%s.php' % name
for name in ('accessibility_coverage', 'accessibility_grid', 'accessibility_scores', 'content_alt', 'content_fix',
             'content_sources', 'course_accessibility', 'document_check', 'scorm_check', 'accessibility_statement',
             'file_preview', 'document_text'):
    FILES['tests/%s_test.php' % name] = 'tests/%s_test.php' % name

# Other files of the theme that touch the guide: a change in them is listed in the report, to look at by hand.
WATCH = ['lib.php', 'settings.php', 'classes/observer.php', 'classes/hook_callbacks.php', 'classes/privacy/provider.php',
         'classes/output/core_renderer.php', 'classes/course_page.php', 'templates/edit_bar.mustache',
         'templates/management.mustache', 'db/access.php', 'db/caches.php', 'db/events.php', 'db/tasks.php',
         'db/install.xml', 'backup/moodle2/backup_theme_epure_plugin.class.php',
         'backup/moodle2/restore_theme_epure_plugin.class.php', 'classes/palette.php', 'classes/custom_header.php',
         'db/services.php', 'thirdpartylibs.xml', 'templates/footer.mustache', 'layout/drawers.php']

# The libraries of the theme the plugin carries too: copied whole when they change (thirdpartylibs.xml is watched).
THIRDPARTY = ['thirdparty/pdfparser']

# The strings of the guide: these prefixes, and the strings the plugin already has.
PREFIXES = ('courseaccessibility', 'contentcheck_', 'coverage', 'checklist', 'a11yscores', 'a11yhealth',
            'a11ystatement', 'a11ymention', 'a11ywizard', 'a11ymodel', 'a11ystatus', 'a11yentity', 'a11yrate',
            'a11yauditor', 'a11yauditdate', 'a11ynoncompliant', 'a11yderogations', 'a11ydisproportionate',
            'a11ycontact', 'preview_', 'resourcetext', 'cachedef_documenttext')
# The strings of the theme not taken: the measures of the statement are those of the theme; the plugin has its own
# (statementmeasure_01 to 07).
EXCLUDED = ('a11ystatement_measure_',)

# The settings of the guide, as the plugin names them: switched on by courseaccessibility in the theme, by enabled in the
# plugin. Applied before RENAMES, which would rename the component first.
SETTINGS = [
    (r"get_config\('theme_epure', 'courseaccessibility'\)", "get_config('local_epurea11y', 'enabled')"),
    (r"set_config\('courseaccessibility', ([^,()]+), 'theme_epure'\)", r"set_config('enabled', \1, 'local_epurea11y')"),
    (r"unset_config\('courseaccessibility', 'theme_epure'\)", "unset_config('enabled', 'local_epurea11y')"),
]

RENAMES = [
    ('theme_epure_a11ycheck', 'local_epurea11y_check'),
    ('theme_epure_a11yscore', 'local_epurea11y_score'),
    ('theme/epure:useaccessibilityguide', 'local/epurea11y:useguide'),
    ('theme/epure:confirmaccessibility', 'local/epurea11y:confirm'),
    ('/theme/epure/courseaccessibility.php', '/local/epurea11y/index.php'),
    ('/theme/epure/a11yscores_download.php', '/local/epurea11y/scores_download.php'),
    ('/theme/epure/accessibility.php', '/local/epurea11y/statement.php'),
    ('/theme/epure/a11ystatement.php', '/local/epurea11y/statement_edit.php'),
    ('/theme/epure/', '/local/epurea11y/'),
    ('theme_epure', 'local_epurea11y'),
    ("set_secondary_active_tab('epureaccessibility')", "set_secondary_active_tab('localepurea11y')"),
]


def transform(text, path=''):
    """The text of the theme as the plugin names it."""
    for pattern, replacement in SETTINGS:
        text = re.sub(pattern, replacement, text)
    for old, new in RENAMES:
        text = text.replace(old, new)
    if path in ('classes/content_colours.php', 'classes/document_style.php'):
        text = re.sub(r'\bpalette::', 'colour::', text)
        text = text.replace('custom_header::colours(', 'colour::colours(')
    return text


def git(*args, check=True):
    return subprocess.run(['git', '-C', THEME] + list(args), capture_output=True, text=True, check=check).stdout


def at(ref, path):
    """A file of the theme at a commit, None when it is not there."""
    result = subprocess.run(['git', '-C', THEME, 'show', '%s:%s' % (ref, path)], capture_output=True, text=True)
    return result.stdout if result.returncode == 0 else None


def strings(text):
    """The strings of a language file: key → the whole line(s) of its definition."""
    found = {}
    for entry in re.split(r"(?m)^(?=\$string\[')", text or ''):
        match = re.match(r"\$string\['([^']+)'\]", entry)
        if match:
            found[match.group(1)] = entry.rstrip() + '\n'
    return found


def port_strings(old, new, report):
    changed = False
    for lang in ('en', 'fr'):
        path = os.path.join(PLUGIN, 'lang', lang, 'local_epurea11y.php')
        content = open(path, encoding='utf-8').read()
        head, body = content.split("defined('MOODLE_INTERNAL') || die();\n\n", 1)
        mine = strings(body)
        before = {k: transform(v) for k, v in strings(at(old, 'lang/%s/theme_epure.php' % lang)).items()}
        after = {k: transform(v) for k, v in strings(at(new, 'lang/%s/theme_epure.php' % lang)).items()}
        for key in sorted(set(before) | set(after)):
            ours = (key in mine or key.startswith(PREFIXES)) and not key.startswith(EXCLUDED)
            if not ours or before.get(key) == after.get(key):
                continue
            if key in mine and before.get(key) is not None and mine[key] != before[key]:
                report.append('- string `%s` (%s): changed in the plugin and in the theme, kept as in the plugin; '
                              'the theme says now: `%s`' % (key, lang, (after.get(key) or '(removed)').strip()))
                continue
            if after.get(key) is None:
                mine.pop(key, None)
                report.append('- string `%s` (%s) removed' % (key, lang))
            else:
                mine[key] = after[key]
                report.append('- string `%s` (%s) %s' % (key, lang, 'changed' if key in before else 'added'))
            changed = True
        with open(path, 'w', encoding='utf-8') as f:
            f.write(head + "defined('MOODLE_INTERNAL') || die();\n\n" + ''.join(mine[k] for k in sorted(mine)))
    return changed


def main():
    old = open(REF).read().strip()
    new = git('rev-parse', 'HEAD').strip()
    if old == new:
        print('The guide of the theme has not changed since', old)
        return 0
    report = ['Changes of the guide of the theme Épure, from %s to %s.' % (old[:12], new[:12]), '']
    conflicts = []
    for theme_path, plugin_path in FILES.items():
        before, after = at(old, theme_path), at(new, theme_path)
        if before == after:
            continue
        target = os.path.join(PLUGIN, plugin_path)
        if after is None:
            report.append('- `%s` removed from the theme: look whether `%s` must go' % (theme_path, plugin_path))
            continue
        after = transform(after, theme_path)
        if before is None or not os.path.exists(target):
            os.makedirs(os.path.dirname(target), exist_ok=True)
            open(target, 'w', encoding='utf-8').write(after)
            report.append('- `%s` added' % plugin_path)
            continue
        before = transform(before, theme_path)
        base = target + '.theme-base'
        other = target + '.theme-new'
        open(base, 'w', encoding='utf-8').write(before)
        open(other, 'w', encoding='utf-8').write(after)
        result = subprocess.run(['git', 'merge-file', '-L', 'plugin', '-L', 'theme before', '-L', 'theme now',
                                 target, base, other], capture_output=True, text=True)
        os.remove(base)
        os.remove(other)
        if result.returncode:
            conflicts.append(plugin_path)
            report.append('- `%s`: **conflicts** to settle by hand (markers <<<<<<<)' % plugin_path)
        else:
            report.append('- `%s` updated' % plugin_path)
    if port_strings(old, new, report):
        pass
    for library in THIRDPARTY:
        if git('diff', '--name-only', old, new, '--', library).split():
            target = os.path.join(PLUGIN, library)
            shutil.rmtree(target, ignore_errors=True)
            os.makedirs(target)
            archive = subprocess.run(['git', '-C', THEME, 'archive', new, library], capture_output=True, check=True)
            subprocess.run(['tar', '-x', '--strip-components=%d' % library.count('/'), '-C',
                            os.path.dirname(target)], input=archive.stdout, check=True)
            report.append('- `%s` copied again from the theme: look at its version in `thirdpartylibs.xml`' % library)
    changed_scss = git('diff', '--name-only', old, new, '--', 'scss').split()
    if changed_scss:
        subprocess.run([sys.executable, os.path.join(PLUGIN, 'tools', 'build_styles.py'), THEME,
                        os.path.join(PLUGIN, 'styles.css')], check=True)
        report.append('- `styles.css` built again (%s)' % ', '.join(changed_scss))
    watched = [p for p in git('diff', '--name-only', old, new).split() if p in WATCH]
    if watched:
        report += ['', 'Changed in the theme, to look at by hand (the plugin has its own version of them):', '']
        report += ['- `%s`' % p for p in watched]
    report += ['', 'The CI job « Parity with the theme Épure » (tools/parity.py) checks that the plugin differs from the '
               'theme only as tools/divergences.txt declares: once the conflicts are settled, a difference on purpose '
               'is declared with `python3 tools/parity.py <theme> --update`.']
    js = [p for p in FILES.values() if p.startswith('amd/src/')]
    report += ['', 'The JavaScript (%s) is built again by the workflow (grunt amd).' % ', '.join(js)]
    open(REF, 'w').write(new + '\n')
    text = '\n'.join(report) + '\n'
    print(text)
    if REPORT:
        open(REPORT, 'w', encoding='utf-8').write(text)
    return 2 if conflicts else 1


if __name__ == '__main__':
    sys.exit(main())
