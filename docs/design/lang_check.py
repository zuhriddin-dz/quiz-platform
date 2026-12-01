"""Checks the three language files against each other and against the code.

There is no PHP runtime on this machine, so `php -l` cannot say whether
`lang/*/app.php` still parses, and nothing else would notice a key that exists
in English and not in Uzbek until someone switched language and saw a raw
`studio.publish_title` on screen.

Four checks, in the order they fail most often:

  1. Each file parses as the restricted array grammar these files use.
  2. All three have exactly the same set of key paths.
  3. Every `:placeholder` in English appears in the other two. A translator who
     drops `:title` ships a sentence with a hole in it, and no test would see
     it.
  4. Every key the front end asks for with `t('...')`, and every key PHP asks
     for with `__('app. ...')` or `trans_choice`, exists in English.

Run from anywhere:  python docs/design/lang_check.py
"""

import pathlib
import re
import sys

PROJECT = pathlib.Path(__file__).resolve().parents[2]
LANGS = ('en', 'ru', 'uz')
GROUP = 'app'


# ----------------------------------------------------------------- the parser

class Reader:
    """A reader for the one shape these files have: nested arrays of strings."""

    def __init__(self, text, name):
        self.s = text
        self.i = 0
        self.name = name

    def fail(self, message):
        line = self.s.count('\n', 0, self.i) + 1
        sys.exit('%s:%d: %s' % (self.name, line, message))

    def skip(self):
        """Whitespace and every comment form these files use."""
        while self.i < len(self.s):
            c = self.s[self.i]

            if c in ' \t\r\n':
                self.i += 1
            elif self.s.startswith('/*', self.i):
                end = self.s.find('*/', self.i)
                if end == -1:
                    self.fail('unterminated block comment')
                self.i = end + 2
            elif self.s.startswith('//', self.i) or c == '#':
                end = self.s.find('\n', self.i)
                self.i = len(self.s) if end == -1 else end
            else:
                return

    def string(self):
        """A PHP string literal, in either quote style.

        Single quotes escape only the quote and the backslash. Double quotes
        escape more, but the only one these files use is the quote itself, in
        "Time's up" -- which is the whole reason a double-quoted string appears
        in them at all.
        """
        quote = self.s[self.i]

        if quote not in ("'", '"'):
            self.fail('expected a string')

        self.i += 1
        out = []

        while self.i < len(self.s):
            c = self.s[self.i]

            if c == chr(92):
                nxt = self.s[self.i + 1:self.i + 2]
                out.append(nxt if nxt in (quote, chr(92)) else chr(92) + nxt)
                self.i += 2
            elif c == quote:
                self.i += 1
                return ''.join(out)
            else:
                out.append(c)
                self.i += 1

        self.fail('unterminated string')

    def key(self):
        self.skip()

        if self.s[self.i] in ("'", '"'):
            return self.string()

        match = re.match(r'\d+', self.s[self.i:])

        if not match:
            self.fail('expected a key')

        self.i += match.end()

        return match.group(0)

    def value(self):
        self.skip()

        if self.s[self.i] == '[':
            return self.array()

        return self.string()

    def array(self):
        if self.s[self.i] != '[':
            self.fail('expected [')

        self.i += 1
        out = {}

        while True:
            self.skip()

            if self.i >= len(self.s):
                self.fail('unterminated array')

            if self.s[self.i] == ']':
                self.i += 1
                return out

            key = self.key()
            self.skip()

            if not self.s.startswith('=>', self.i):
                self.fail('expected => after %r' % key)

            self.i += 2
            out[key] = self.value()

            self.skip()

            if self.i < len(self.s) and self.s[self.i] == ',':
                self.i += 1


def load(locale):
    path = PROJECT / 'lang' / locale / (GROUP + '.php')
    text = path.read_text(encoding='utf-8')

    marker = 'return'
    start = text.find(marker)

    if start == -1:
        sys.exit('%s: no return statement' % path)

    reader = Reader(text, str(path.relative_to(PROJECT)))
    reader.i = start + len(marker)
    reader.skip()

    return reader.array()


def flatten(node, prefix=''):
    out = {}

    for key, value in node.items():
        path = prefix + key

        if isinstance(value, dict):
            out.update(flatten(value, path + '.'))
        else:
            out[path] = value

    return out


# ------------------------------------------------------------------ the checks

issues = []

flat = {}

for locale in LANGS:
    flat[locale] = flatten(load(locale))

english = flat['en']

for locale in LANGS[1:]:
    missing = sorted(set(english) - set(flat[locale]))
    extra = sorted(set(flat[locale]) - set(english))

    for key in missing:
        issues.append('%s: missing %s' % (locale, key))

    for key in extra:
        issues.append('%s: has %s, which English does not' % (locale, key))

PLACEHOLDER = re.compile(r':([a-z_]+)')

for locale in LANGS[1:]:
    for key, source in english.items():
        if key not in flat[locale]:
            continue

        wanted = set(PLACEHOLDER.findall(source))
        got = set(PLACEHOLDER.findall(flat[locale][key]))

        for name in sorted(wanted - got):
            issues.append('%s: %s drops :%s' % (locale, key, name))

        for name in sorted(got - wanted):
            issues.append('%s: %s adds :%s' % (locale, key, name))

# Plural forms: English and Uzbek take two at most, Russian three.
LIMITS = {'en': 2, 'uz': 2, 'ru': 3}

for locale in LANGS:
    for key, value in flat[locale].items():
        forms = value.count('|') + 1

        if forms > LIMITS[locale]:
            issues.append('%s: %s has %d plural forms' % (locale, key, forms))

# Keys the code asks for. A key that is built at run time cannot be checked
# here, so both patterns require the literal to be the WHOLE argument: a
# trailing `,` or `)` after the closing quote. Without that, PHP's
# `__('app.studio.status_'.$this->value)` is read as a request for the key
# `studio.status_`, which no language file has and none should.
USED = re.compile(r"\bt\(\s*'([a-z0-9_.]+)'\s*[,)]")
PHP_USED = re.compile(r"(?:__|trans_choice)\(\s*'app\.([a-z0-9_.]+)'\s*[,)]")

for folder, pattern, suffixes in (
    ('resources/js', USED, ('.vue', '.ts')),
    ('app', PHP_USED, ('.php',)),
):
    for path in sorted((PROJECT / folder).rglob('*')):
        if path.suffix not in suffixes:
            continue

        for key in pattern.findall(path.read_text(encoding='utf-8')):
            if key not in english:
                issues.append(
                    '%s: asks for %s, which English does not have'
                    % (path.relative_to(PROJECT), key)
                )

if issues:
    print('\n'.join(issues))
    sys.exit(1)

print('%d keys, %d languages, consistent.' % (len(english), len(LANGS)))
