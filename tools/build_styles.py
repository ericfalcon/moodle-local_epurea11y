#!/usr/bin/env python3
"""Builds styles.css from the SCSS of the guide in the theme Épure.

The plugin cannot ship SCSS (only themes can): the rules of the guide are taken from the theme, their nesting flattened,
and each colour of the theme (--epure-…) given a fallback, so that they suit any theme and take the colours of Épure
when it is the theme of the site.

Usage: tools/build_styles.py <checkout of moodle-theme_epure> [styles.css]
"""
import re
import sys

THEME = sys.argv[1]
OUT = sys.argv[2] if len(sys.argv) > 2 else 'styles.css'
SCSS = THEME + '/scss/epure/'

# The colours and sizes of the theme, with a fallback for the other themes.
FALLBACKS = {
    'ink': '#1d2125', 'ink-muted': '#545b62', 'border': '#dee2e6', 'surface': '#fff', 'surface-muted': '#f5f6f8',
    'brand': 'var(--bs-primary, var(--primary, #0f6cbf))', 'on-brand': '#fff',
    'accent': 'var(--bs-primary, var(--primary, #0f6cbf))', 'focus': 'var(--bs-primary, var(--primary, #0f6cbf))',
    'radius': '.5rem', 'radius-lg': '.75rem', 'radius-pill': '999px', 'radius-sm': '.25rem',
    'state-done': '#1e7a3c', 'state-done-soft': '#e6f4ea', 'state-late': '#b3261e', 'state-late-soft': '#fdecea',
    'brand-soft': '#e7f0fa', 'motion': '.2s', 'ease': 'ease',
    'state-soon': '#8a4b00', 'state-soon-soft': '#fff4e0', 'state-ink': '#1d2125', 'state-bg': '#f5f6f8',
}


def block(text, start_pattern):
    """The rule that starts with a selector, up to its closing brace, with the comment lines just above it."""
    match = re.search(start_pattern, text, re.M)
    if not match:
        raise SystemExit('Not found in the theme: ' + start_pattern)
    depth, i = 0, text.index('{', match.start())
    while True:
        if text[i] == '{':
            depth += 1
        elif text[i] == '}':
            depth -= 1
            if depth == 0:
                return text[match.start():i + 1]
        i += 1


def source():
    """The SCSS of the guide: its own file, the check of the editors, the scores of the management dashboard, the
    accessibility statement and the preview of the files."""
    parts = [open(SCSS + '_a11yguide.scss', encoding='utf-8').read()]
    parts.append(block(open(SCSS + '_forms.scss', encoding='utf-8').read(), r'^\.epure-contentcheck-field\s*\{'))
    management = open(SCSS + '_management.scss', encoding='utf-8').read()
    for selector in ('epure-management-choose', 'epure-management-note', 'epure-management-table',
                     'epure-management-bar'):
        parts.append(block(management, r'^\.' + selector + r'\s*\{').replace('epure-management-', 'epure-a11yscores-'))
    for match in re.finditer(r'^\.epure-a11yscores-[a-z-]+\s*\{', management, re.M):
        parts.append(block(management, '^' + re.escape(match.group(0))))
    # The accessibility statement, its mention and its form step by step; the preview of the files.
    footer = open(SCSS + '_footer.scss', encoding='utf-8').read()
    for selector in ('epure-a11y-mention', 'epure-a11y-statement', 'epure-a11y-statement-contact',
                     'epure-a11y-statement-head', 'epure-a11y-statement-actions', 'epure-a11ywizard-steps',
                     'epure-a11ywizard-intro', 'epure-a11ywizard-view'):
        parts.append(block(footer, r'^\.' + selector + r'\s*\{'))
    parts.append(open(SCSS + '_preview.scss', encoding='utf-8').read())
    parts.append('''@media (forced-colors: active) {
    .epure-a11yscores-bar { border: 1px solid currentColor; }
    .epure-a11yscores-fill, .epure-a11yscores-weekbar span {
        forced-color-adjust: none;
        background-color: Highlight;
    }
}''')
    return '\n'.join(parts)


def flatten(src):
    """CSS from SCSS made of nesting, « & », @media and the breakpoints of Bootstrap only."""
    src = re.sub(r'/\*.*?\*/', '', src, flags=re.S)
    src = '\n'.join(re.sub(r'(^|\s)//.*$', '', line) for line in src.split('\n'))
    src = src.replace('@include media-breakpoint-up(md)', '@media (min-width: 768px)')
    src = src.replace('@include media-breakpoint-down(md)', '@media (max-width: 767.98px)')
    for unsupported in ('$', '@include', '@extend', '#{'):
        if unsupported in src:
            raise SystemExit('The SCSS of the guide uses « %s »: port this part by hand.' % unsupported)
    pos = 0

    def parse():
        nonlocal pos
        items, buf = [], ''
        while pos < len(src):
            c = src[pos]
            pos += 1
            if c == '{':
                items.append(('rule', buf.strip(), parse()))
                buf = ''
            elif c == '}':
                if buf.strip():
                    items.append(('decl', buf.strip()))
                return items
            elif c == ';':
                if buf.strip():
                    items.append(('decl', buf.strip()))
                buf = ''
            else:
                buf += c
        return items

    def combine(parents, selector):
        selectors = [s.strip() for s in selector.split(',')]
        if not parents:
            return selectors
        return [s.replace('&', p) if '&' in s else p + ' ' + s for p in parents for s in selectors]

    out = []

    def walk(items, parents, media):
        decls = [i[1] for i in items if i[0] == 'decl']
        if decls and parents:
            out.append((media, parents, decls))
        for item in items:
            if item[0] != 'rule':
                continue
            if item[1].startswith('@media'):
                walk(item[2], parents, item[1] if not media else media + ' and ' + item[1][6:].strip())
            else:
                walk(item[2], combine(parents, item[1]), media)

    walk(parse(), [], None)
    css = []
    for media, selectors, decls in out:
        rule = ',\n'.join(selectors) + ' {\n' + ''.join('    %s;\n' % d for d in decls) + '}\n'
        if media:
            rule = '@media ' + media[6:].strip() + ' {\n' + ''.join(
                ('    ' + line if line else '') + '\n' for line in rule.rstrip('\n').split('\n')) + '}\n'
        css.append(rule)
    return '\n'.join(css)


def fallbacks(css):
    def replace(match):
        name = match.group(1)
        if name not in FALLBACKS:
            raise SystemExit('A colour of the theme without a fallback: --epure-' + name + ' (add it to FALLBACKS).')
        return 'var(--epure-%s, %s)' % (name, FALLBACKS[name])
    return re.sub(r'var\(--epure-([a-z0-9-]+)\)', replace, css)


HEADER = '''/**
 * Styles of local_epurea11y: the guide « Accessibility of the course », its line and its points in edit mode, the check
 * of the editors, the reminder, the page « What is covered », the scores of the courses, the accessibility statement and
 * the preview of the files. Each state says itself in
 * words: the colours only repeat it.
 *
 * Built by tools/build_styles.py from the SCSS of the theme Épure: do not change by hand, but the end of the file.
 * The colours are those of the theme Épure when it is the theme of the site (its variables --epure-…), else accessible
 * colours that suit any theme (Boost, Classic and the others).
 */

'''

FOOTER = '''
/* The address of the statement in the settings, a long word: it goes to the line at 320 pixels (WCAG 1.4.10). */
.local-epurea11y-statementsettings {
    overflow-wrap: anywhere;
}

/* The link to the statement in the footer, alone on its line: a target of 24 pixels high (WCAG 2.5.8). */
.epure-a11y-footer-link a {
    display: inline-flex;
    align-items: center;
    min-height: 1.5rem;
}

/* The dark mode of Boost (Moodle 5.2 and later, data-bs-theme="dark"): the fallbacks above are for a light page, so
   there they take the colours of Bootstrap for the mode (WCAG 1.4.3). Épure always shows its pages in light mode
   (data-bs-theme="light"), with its own colours and its own dark display: nothing changes with it. */
[data-bs-theme="dark"] {
    --epure-ink: var(--bs-body-color);
    --epure-ink-muted: var(--bs-secondary-color);
    --epure-state-ink: var(--bs-body-color);
    --epure-surface: var(--bs-body-bg);
    --epure-surface-muted: var(--bs-tertiary-bg);
    --epure-state-bg: var(--bs-tertiary-bg);
    --epure-border: var(--bs-border-color);
    --epure-brand-soft: var(--bs-primary-bg-subtle);
    --epure-state-done: #75c98e;
    --epure-state-done-soft: #12301c;
    --epure-state-late: #ff8a80;
    --epure-state-late-soft: #3b1513;
    --epure-state-soon: #ffb74d;
    --epure-state-soon-soft: #3a2600;
}
/* The line of the guide under the header of a course in edit mode, with any theme. */
.local-epurea11y-editbar {
    margin: 0 0 1rem;
    padding: .5rem .75rem;
    border: 1px solid var(--epure-border, #dee2e6);
    border-radius: var(--epure-radius, .5rem);
    background-color: var(--epure-surface, #fff);
}

/* With Boost and the themes made from it, the page scrolls in #page, not in html: the room kept for the bar of saving
   there too, so that the point focused or scrolled to is never hidden under it (WCAG 2.4.11). */
#page:has(.epure-a11yguide-save) {
    scroll-padding-bottom: 5rem;
}

/* The colours of the theme: each swatch beside its value, the sample of its text on its background. */
.epure-themecolours-swatch {
    display: inline-block;
    width: 1.25rem;
    height: 1.25rem;
    vertical-align: middle;
    border: 1px solid #6a737b;
    border-radius: .25rem;
}

.epure-themecolours code {
    color: inherit;
}

/* The sample shows the pair as it is, too pale if it is: drawn by the CSS, it is an illustration, not a text to read;
   the ratio is written beside it. */
.epure-themecolours-sample::before {
    content: attr(data-sample);
}

.epure-themecolours-sample {
    display: inline-block;
    padding: 0 .4rem;
    margin-right: .25rem;
    font-weight: 700;
    border: 1px solid #6a737b;
    border-radius: .25rem;
}

.epure-themecolours-live:not(:empty) {
    margin-top: .25rem;
}

/* The links of the plugin underlined, whatever the theme: some themes (Moove) take the underline away, and a link told
   from its text by its colour only is missed by those who do not see the colours (WCAG 1.4.1). */
:where([class^="epure-"], [class*=" epure-"]) a:not(.btn):not(.nav-link):not(.dropdown-item) {
    text-decoration: underline;
}

/* The previous and next buttons of the preview: their action above the name of the file. The rule of the guide has the
   weight of .btn, which some themes (Boost) load after the plugin and which keeps them on one line. */
.btn.epure-preview-previous,
.btn.epure-preview-next {
    display: flex;
}

.btn.epure-preview-previous[hidden],
.btn.epure-preview-next[hidden] {
    display: none;
}
'''

with open(OUT, 'w', encoding='utf-8') as f:
    f.write(HEADER + fallbacks(flatten(source())).strip() + '\n' + FOOTER)
print('Built', OUT)
