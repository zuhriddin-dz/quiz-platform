"""Approximate the Pint rules that bulk edits break, since PHP is unavailable.

This is NOT a substitute for `vendor/bin/pint --test`. It covers the mechanical
whitespace and import rules in Laravel's preset that deleting lines tends to
violate, which is what took the linter job red after a large removal:

  no_trailing_whitespace      trailing spaces on a line
  no_extra_blank_lines        two or more blank lines in a row
  no_blank_lines_after_brace  a blank line straight after `{`
  no_blank_line_before_brace  a blank line straight before `}`
  single_blank_line_at_eof    exactly one newline at the end
  ordered_imports             `use` statements sorted alphabetically

Run it, fix what it reports, and still run Pint before trusting the result.
"""

import pathlib
import sys

PROJECT = pathlib.Path(__file__).resolve().parents[2]
ROOTS = ('app', 'tests', 'database', 'config', 'routes')

problems = []

for root in ROOTS:
    for f in sorted((PROJECT / root).rglob('*.php')):
        rel = f.relative_to(PROJECT)
        text = f.read_text(encoding='utf-8')
        lines = text.split('\n')

        for i, line in enumerate(lines, 1):
            if line != line.rstrip():
                problems.append(f'{rel}:{i}: trailing whitespace')

        for i in range(len(lines) - 1):
            if lines[i].strip() == '' and lines[i + 1].strip() == '':
                # The final newline leaves one empty trailing element.
                if i + 2 < len(lines):
                    problems.append(f'{rel}:{i + 1}: two blank lines in a row')
                    break

        for i in range(len(lines) - 1):
            if lines[i].rstrip().endswith('{') and lines[i + 1].strip() == '':
                problems.append(f'{rel}:{i + 2}: blank line after an opening brace')
                break

        for i in range(1, len(lines)):
            if lines[i].strip() in ('}', '};') and lines[i - 1].strip() == '':
                problems.append(f'{rel}:{i}: blank line before a closing brace')
                break

        if not text.endswith('\n') or text.endswith('\n\n'):
            problems.append(f'{rel}: file should end with exactly one newline')

        imports = [l for l in lines if l.startswith('use ') and l.endswith(';')]
        if imports != sorted(imports):
            problems.append(f'{rel}: `use` statements are not in alphabetical order')

if problems:
    print(f'{len(problems)} likely Pint issue(s):')
    for p in problems:
        print('  ' + p)
    sys.exit(1)

print('no obvious Pint whitespace or import issues')
