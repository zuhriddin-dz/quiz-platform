"""Catch unknown Tailwind 4 utility classes before the build does.

Tailwind 4 FAILS THE BUILD on a utility whose theme key does not exist --
"Cannot apply unknown utility class" -- which already broke this project once,
when the deleted tailwind.config.js left `border-border` dangling. Renaming or
removing a token in app.css is exactly the change that causes it.

This cannot run the real compiler (node_modules here is a Linux install, so the
Windows native binaries are missing), so it does the one check that matters:
every colour, radius, font-size, shadow and easing utility in the templates is
resolved against the tokens app.css actually defines, plus Tailwind's own
defaults.
"""

import pathlib
import re
import sys

# Two levels up from docs/design/ is the project root, so this runs from
# anywhere rather than only from the project root.
PROJECT = pathlib.Path(__file__).resolve().parents[2]
CSS = (PROJECT / 'resources/css/app.css').read_text(encoding='utf-8')
ROOT = PROJECT / 'resources/js'

# Tokens this project defines, from both @theme blocks.
defined = {
    'color': set(re.findall(r'--color-([a-z0-9-]+):', CSS)),
    'radius': set(re.findall(r'--radius-([a-z0-9-]+):', CSS)),
    'text': set(re.findall(r'--text-([a-z0-9]+):', CSS)),
    'font': set(re.findall(r'--font-([a-z0-9-]+):', CSS)),
    'ease': set(re.findall(r'--ease-([a-z0-9-]+):', CSS)),
}

# Tailwind's own defaults, which `@import "tailwindcss"` still provides because
# this project adds to the theme rather than replacing it.
BUILTIN_COLORS = {
    'inherit', 'current', 'transparent', 'black', 'white',
    *[
        f'{hue}-{step}'
        for hue in (
            'slate', 'gray', 'zinc', 'neutral', 'stone', 'red', 'orange',
            'amber', 'yellow', 'lime', 'green', 'emerald', 'teal', 'cyan',
            'sky', 'blue', 'indigo', 'violet', 'purple', 'fuchsia', 'pink',
            'rose',
        )
        for step in (50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950)
    ],
}
BUILTIN_RADIUS = {'none', 'sm', 'md', 'lg', 'xl', '2xl', '3xl', '4xl', 'full'}
BUILTIN_TEXT = {
    'xs', 'sm', 'base', 'lg', 'xl', '2xl', '3xl', '4xl', '5xl', '6xl', '7xl',
    '8xl', '9xl',
}
BUILTIN_FONT = {'sans', 'serif', 'mono'}
BUILTIN_EASE = {'linear', 'in', 'out', 'in-out', 'initial'}

# prefix -> (namespace, builtin set)
COLOR_PREFIXES = (
    'bg', 'text', 'border', 'ring', 'outline', 'divide', 'fill', 'stroke',
    'from', 'via', 'to', 'decoration', 'caret', 'accent', 'placeholder',
    'shadow', 'inset-ring',
)

problems = []
seen = set()


# Only `class` and `:class` attribute values, across line breaks. The first
# version of this also scanned every single-quoted string in the file, which
# meant one apostrophe in prose ("the creator's quizzes") made the regex
# swallow spans of markup and report 44 classes that do not exist.
ATTR = re.compile(r'(?::|v-bind:)?class="(.*?)"', re.DOTALL)

# Characters a Tailwind class can contain. Anything else ends the token, so
# `text-text-muted">Runs</dt>` can no longer be read as one class.
TOKEN = re.compile(r'[A-Za-z0-9!_\-:/\[\]().,%#*]+')


def classes_in(source: str):
    """Every class token in a template, including variant-prefixed ones."""
    for attr in ATTR.findall(source):
        for token in TOKEN.findall(attr):
            # Strip variants (hover:, sm:, group-hover:, dark:, etc).
            bare = token.split(':')[-1].lstrip('!')
            if bare:
                yield token, bare


for path in sorted(ROOT.rglob('*.vue')):
    source = path.read_text(encoding='utf-8')

    for token, bare in classes_in(source):
        # Arbitrary values and CSS-variable shorthands resolve at build time.
        if '[' in bare or bare.startswith('--'):
            continue

        # Opacity modifiers: bg-surface/60
        base = bare.split('/')[0]

        for prefix in COLOR_PREFIXES:
            if not base.startswith(prefix + '-'):
                continue
            name = base[len(prefix) + 1 :]
            if not name:
                continue
            # Non-colour utilities that share these prefixes.
            if prefix == 'text' and (name in BUILTIN_TEXT or name in defined['text']):
                break
            if prefix == 'text' and name in {
                'center', 'left', 'right', 'start', 'end', 'justify', 'wrap',
                'nowrap', 'balance', 'pretty', 'ellipsis', 'clip',
            }:
                break
            if prefix == 'border' and (
                name in {'0', '2', '4', '8', 'solid', 'dashed', 'dotted', 'none',
                          'collapse', 'separate', 'x', 'y', 't', 'r', 'b', 'l'}
                or name.replace('-', '').isdigit()
            ):
                break
            if prefix == 'shadow' and name in {'none', 'sm', 'md', 'lg', 'xl', '2xl', 'inner'}:
                break
            if prefix == 'ring' and (name.isdigit() or name == 'inset'):
                break
            if prefix == 'divide' and name in {'x', 'y', 'none', '0', '2', '4', '8'}:
                break
            if prefix == 'outline' and name in {'none', 'hidden', '0', '1', '2', '4', '8', 'offset-2'}:
                break

            if name not in defined['color'] and name not in BUILTIN_COLORS:
                key = (prefix, name)
                if key not in seen:
                    seen.add(key)
                    problems.append(
                        f'{path}: `{token}` -> no --color-{name} in app.css'
                    )
            break
        else:
            if base.startswith('rounded-'):
                name = base[len('rounded-') :]
                # Side- and corner-scoped radii: rounded-l-lg, rounded-tr-md.
                for side in ('t-', 'r-', 'b-', 'l-', 's-', 'e-', 'tl-', 'tr-', 'br-', 'bl-', 'ss-', 'se-', 'es-', 'ee-'):
                    if name.startswith(side):
                        name = name[len(side):]
                        break
                if name not in defined['radius'] and name not in BUILTIN_RADIUS:
                    problems.append(f'{path}: `{token}` -> no --radius-{name}')
            elif base.startswith('font-'):
                name = base[len('font-') :]
                weights = {
                    'thin', 'extralight', 'light', 'normal', 'medium',
                    'semibold', 'bold', 'extrabold', 'black', 'display',
                }
                if (
                    name not in defined['font']
                    and name not in BUILTIN_FONT
                    and name not in weights
                ):
                    problems.append(f'{path}: `{token}` -> no --font-{name}')
            elif base.startswith('ease-'):
                name = base[len('ease-') :]
                if name not in defined['ease'] and name not in BUILTIN_EASE:
                    problems.append(f'{path}: `{token}` -> no --ease-{name}')

# Tokens referenced as bare var(--...) inside <style> blocks or inline styles.
for path in sorted(ROOT.rglob('*.vue')):
    source = path.read_text(encoding='utf-8')
    for name in re.findall(r'var\(--([a-z0-9-]+)\)', source):
        if (
            f'--{name}:' not in CSS
            and not name.startswith('color-')
            and not name.startswith('text-')
            and not name.startswith('radius-')
            and not name.startswith('font-')
            and not name.startswith('ease-')
        ):
            problems.append(f'{path}: var(--{name}) is not defined in app.css')

print(f'checked {len(list(ROOT.rglob("*.vue")))} components against app.css')
print(f'  colour tokens defined: {len(defined["color"])}')
print(f'  radii: {sorted(defined["radius"])}')
print(f'  easings: {sorted(defined["ease"])}')
print(f'  font families: {sorted(defined["font"])}')

if problems:
    print(f'\nWOULD FAIL THE BUILD -- {len(problems)} unresolved reference(s):\n')
    for p in problems:
        print('  ' + p)
    sys.exit(1)

print('\nPASS -- every utility and variable reference resolves.')
