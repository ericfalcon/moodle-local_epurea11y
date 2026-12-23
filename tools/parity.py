#!/usr/bin/env python3
"""Checks that the plugin differs from the theme Épure only where it says so.

The files of the guide are carried from the theme by tools/port_from_theme.py, renamed as the plugin names them
(FILES, SETTINGS and RENAMES there). What the plugin changes on purpose (its own setting, no company style of the theme,
the campus of IOMAD on the whole platform…) is declared in tools/divergences.txt: for each file, the lines of the theme
that the plugin does not have (-) and the lines it has instead (+), once the theme renamed as the plugin names things
(in the words of the theme, the renames undone, a name forgotten in a port would read as the theme and hide); without
their place, so that a port that carries other changes of the
theme does not move them; and without the comments, whose wording changes from a port to another without changing what
the code does (--comments keeps them).

This script compares the theme at the commit of tools/theme_epure.ref, renamed, with the plugin, and fails when they
differ otherwise than declared: a name forgotten in a port (a setting, an address, a table), a change of the theme lost,
or a change of the plugin not declared. A change made on purpose is declared with --update, and the diff of
tools/divergences.txt shows it in its pull request.

Usage: tools/parity.py <checkout of moodle-theme_epure with its history> [--update] [--comments]
Exit status: 0 alike, 1 different from the declaration (or the declaration written again with --update). A theme gone
further than the reference (a port not made yet) is a warning, not an error.
"""
import difflib
import os
import re
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import port_from_theme as port  # noqa: E402

DECLARED = os.path.join(port.PLUGIN, 'tools', 'divergences.txt')
HEADER = ('# The differences of the plugin with the theme Épure, on purpose (tools/parity.py, checked by the CI).\n'
          '# For each file, the theme renamed as the plugin names things: the lines of the theme that the plugin does\n'
          '# not have (-), and its own (+); the comments left out. Again: python3 tools/parity.py <theme> --update\n')
# A line of comment: a docblock, a comment of PHP or JavaScript, a comment of a template, or nothing.
COMMENT = re.compile(r'^\s*(\*|//|/\*|#(?!\[)|\{\{!|$)')


def divergences(comments=False):
    """The differences of the plugin with the theme at the commit of the reference, file by file."""
    ref = open(port.REF).read().strip()
    found = {}
    for theme_path, plugin_path in sorted(port.FILES.items(), key=lambda item: item[1]):
        theme = port.at(ref, theme_path)
        target = os.path.join(port.PLUGIN, plugin_path)
        mine = open(target, encoding='utf-8').read() if os.path.exists(target) else None
        if theme is None and mine is None:
            continue
        if theme is None or mine is None:
            found[plugin_path] = ['! only in the %s' % ('plugin' if theme is None else 'theme')]
            continue
        # In the words of the plugin: undone, the renames would make a name forgotten in a port (a setting of the
        # theme left as it is) read as the theme, and hide it.
        lines = [line for line in difflib.unified_diff(
                     port.transform(theme, theme_path).splitlines(), mine.splitlines(), lineterm='', n=0)
                 if line[:1] in '+-' and not line.startswith(('+++', '---'))
                 and (comments or not COMMENT.match(line[1:]))]
        if lines:
            found[plugin_path] = lines
    return found


def write(found):
    text = HEADER
    for path, lines in found.items():
        text += '\n== %s\n' % path + ''.join(line + '\n' for line in lines)
    return text


def behind():
    """The commits of the theme since the reference that change the files of the guide: a port not made yet.

    The parity holds against the theme as it was at the last port; a theme gone further is not an error (the port of
    the next night carries it), but it is said, on the CI and in a release.
    """
    ref = open(port.REF).read().strip()
    commits = port.git('rev-list', '--count', '%s..HEAD' % ref, '--', *port.FILES.keys(), check=False).strip()
    count = int(commits or 0)
    if count:
        text = ('The port is behind the theme Épure: %d commit(s) of the theme change the files of the guide since %s '
                '(tools/theme_epure.ref). The workflow « Port from Épure » carries them.' % (count, ref[:12]))
        print('::warning title=Port behind the theme::%s' % text)
        summary = os.environ.get('GITHUB_STEP_SUMMARY')
        if summary:
            open(summary, 'a', encoding='utf-8').write('> [!WARNING]\n> %s\n' % text)
    return count


def main():
    if len(sys.argv) < 2:
        print(__doc__)
        return 2
    if '--update' not in sys.argv:
        behind()
    actual = write(divergences('--comments' in sys.argv))
    declared = open(DECLARED, encoding='utf-8').read() if os.path.exists(DECLARED) else ''
    if '--update' in sys.argv:
        if actual != declared:
            open(DECLARED, 'w', encoding='utf-8').write(actual)
            print('tools/divergences.txt written again: look at its diff before committing it.')
            return 1
        print('tools/divergences.txt is up to date.')
        return 0
    if actual == declared:
        print('The plugin differs from the theme only as tools/divergences.txt declares.')
        return 0
    print('The plugin differs from the theme otherwise than tools/divergences.txt declares (- declared, + now):\n')
    sys.stdout.writelines(difflib.unified_diff(declared.splitlines(True), actual.splitlines(True),
                                               'declared', 'now', n=1))
    print('\nA name forgotten in a port (a setting, an address, a table)? Settle it in the plugin, or name it in '
          'SETTINGS or RENAMES of tools/port_from_theme.py. A difference on purpose? Declare it: '
          'python3 tools/parity.py <theme> --update')
    return 1


if __name__ == '__main__':
    sys.exit(main())
