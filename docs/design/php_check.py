"""Cheap structural checks for PHP, standing in for `php -l` and Pint.

No PHP runtime on this machine, so this catches the two things most likely to
be wrong after a large mechanical edit: unbalanced delimiters, and `use`
statements left behind when the thing they imported was removed.
"""

import pathlib
import re
import sys

BACKSLASH = chr(92)
PROJECT = pathlib.Path(__file__).resolve().parents[2]
roots = [PROJECT / p for p in ('tests', 'app', 'database', 'config')]

# A brace inside a PHP string is not a block. One known case lives in the AI
# tests, which assert on a deliberately truncated JSON fragment.
KNOWN_STRING_BRACES = {'QuizGenerationTest.php'}

issues = []

for root in roots:
    for f in sorted(root.rglob('*.php')):
        s = f.read_text(encoding='utf-8')

        if f.name in KNOWN_STRING_BRACES:
            continue

        for open_char, close_char in (('{', '}'), ('(', ')'), ('[', ']')):
            if s.count(open_char) != s.count(close_char):
                issues.append(
                    f'{f}: unbalanced {open_char}{close_char} '
                    f'{s.count(open_char)}/{s.count(close_char)}'
                )

        for m in re.finditer(r'^use ([A-Za-z0-9_' + re.escape(BACKSLASH) + r']+);', s, re.M):
            name = m.group(1).split(BACKSLASH)[-1]
            after = s[m.end():]
            if not re.search(r'\b' + re.escape(name) + r'\b', after):
                issues.append(f'{f}: unused import {name}')

if issues:
    print(f'{len(issues)} issue(s):')
    for i in issues:
        print('  ' + i)
    sys.exit(1)

print('all PHP balanced, no unused imports')
