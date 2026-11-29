"""Assign semantic roles to ramp steps, then measure every rendered pair.

The point of this file is that no value below is asserted. Each pair names the
background it ACTUALLY renders on, the WCAG 2 threshold that applies to it, and
the script exits non-zero if any required pair misses. A palette is only
finished when this prints PASS.

Thresholds (WCAG 2 AA, the standard better-accessibility cites):
  text            4.5:1
  large text      3:1   (>=24px, or >=18.67px bold)
  UI boundaries   3:1   (control borders, focus rings, meaningful graphics)
"""

import json
import pathlib
import sys

HERE = pathlib.Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))

from color import contrast  # noqa: E402

RAMPS = json.load(open(HERE / 'ramps.json', encoding='utf-8'))


def c(ramp: str, step: int) -> str:
    return RAMPS[ramp][str(step)]


WHITE = '#ffffff'

# ---------------------------------------------------------------- paper mode
#
# Browsing: the catalogue, the Studio, everything that is not a run.

PAPER = {
    'bg': c('neutral', 50),
    'surface': WHITE,
    'surface-soft': c('neutral', 100),
    'surface-sunken': c('neutral', 200),
    # Separators are decorative and exempt; control boundaries are not, which
    # is why these are two tokens and not one.
    'border-subtle': c('neutral', 200),
    'border-strong': c('neutral', 600),
    'text': c('neutral', 950),
    # Two text tiers, not three. The old system had `text-muted` AND
    # `text-faint`, and `text-faint` measured 4.21:1 on the page -- a real
    # failure, used in about forty places for metadata. The honest fix is not a
    # fourth grey: on a light background there is simply no room for a third
    # readable tier above 4.5:1, and the two candidates landed 0.045 apart in
    # OKLCH L, too close to justify separate tokens. Quiet metadata gets its
    # hierarchy from size and weight instead, which costs no contrast at all.
    'text-muted': c('neutral', 700),
    # Brand and primary action. Cold against the warm paper, which is the whole
    # reason the accent moved off amber.
    'accent': c('indigo', 600),
    'accent-hover': c('indigo', 700),
    'accent-text': c('indigo', 700),
    'on-accent': WHITE,
    'success-text': c('green', 700),
    'success-surface': c('green', 50),
    # The role the old system refused to have, because amber was spent on the
    # brand. It now means one thing: attention, not yet failure.
    'warning-text': c('amber', 700),
    'warning-surface': c('amber', 50),
    'danger-text': c('red', 700),
    'danger-border': c('red', 600),
    'danger-surface': c('red', 50),
    'ring': c('indigo', 600),
    # The countdown, drained left to right. Three stops, so the timer carries
    # urgency without ever looking like a button.
    'timer-high': c('green', 600),
    'timer-mid': c('amber', 600),
    'timer-low': c('red', 600),
}

# ---------------------------------------------------------------- night mode
#
# Playing: a cold dark, not the warm ramp reversed, so the two moods are
# unmistakably different surfaces.

NIGHT = {
    'bg': c('shade', 950),
    'surface': c('shade', 800),
    'surface-soft': c('shade', 900),
    'surface-sunken': c('shade', 700),
    'border-subtle': c('shade', 700),
    'border-strong': c('shade', 600),
    'text': c('shade', 100),
    'text-muted': c('shade', 400),
    # Vividness comes down and lightness comes up on dark: the 600 that reads
    # as confident on paper reads as a dim bruise on near-black.
    'accent': c('indigo', 500),
    'accent-hover': c('indigo', 400),
    'accent-text': c('indigo', 400),
    'on-accent': c('shade', 950),
    'success-text': c('green', 400),
    'success-surface': c('green', 950),
    'warning-text': c('amber', 400),
    'warning-surface': c('amber', 950),
    'danger-text': c('red', 400),
    'danger-border': c('red', 400),
    'danger-surface': c('red', 950),
    'ring': c('indigo', 400),
    'timer-high': c('green', 400),
    'timer-mid': c('amber', 400),
    'timer-low': c('red', 400),
}

TEXT = 4.5
LARGE = 3.0
UI = 3.0

# Every pair as it actually renders: (foreground role, background role,
# threshold, what it is).
PAIRS = [
    # Body and metadata text, on each surface it can land on.
    ('text', 'bg', TEXT, 'body text on the page'),
    ('text', 'surface', TEXT, 'body text on a card'),
    ('text', 'surface-soft', TEXT, 'body text on a soft panel'),
    ('text', 'surface-sunken', TEXT, 'body text on a sunken panel'),
    ('text-muted', 'bg', TEXT, 'secondary text on the page'),
    ('text-muted', 'surface', TEXT, 'secondary text on a card'),
    ('text-muted', 'surface-soft', TEXT, 'secondary text on a soft panel'),
    # Links and the accent as text.
    ('accent-text', 'bg', TEXT, 'link on the page'),
    ('accent-text', 'surface', TEXT, 'link on a card'),
    ('accent-text', 'surface-soft', TEXT, 'link on a soft panel'),
    # The filled primary button: its label, and its edge against the page.
    ('on-accent', 'accent', TEXT, 'primary button label'),
    ('on-accent', 'accent-hover', TEXT, 'primary button label, hovered'),
    ('accent', 'bg', UI, 'primary button edge against the page'),
    ('accent', 'surface', UI, 'primary button edge on a card'),
    # Status text, on every surface a status can appear on.
    ('success-text', 'bg', TEXT, 'success text on the page'),
    ('success-text', 'surface', TEXT, 'success text on a card'),
    ('success-text', 'surface-soft', TEXT, 'success text on a soft panel'),
    ('success-text', 'success-surface', TEXT, 'success text on its own tint'),
    ('warning-text', 'bg', TEXT, 'warning text on the page'),
    ('warning-text', 'surface', TEXT, 'warning text on a card'),
    ('warning-text', 'surface-soft', TEXT, 'warning text on a soft panel'),
    ('warning-text', 'warning-surface', TEXT, 'warning text on its own tint'),
    ('danger-text', 'bg', TEXT, 'error text on the page'),
    ('danger-text', 'surface', TEXT, 'error text on a card'),
    ('danger-text', 'surface-soft', TEXT, 'error text on a soft panel'),
    ('danger-text', 'danger-surface', TEXT, 'error text on its own tint'),
    # Control boundaries and the focus ring: 1.4.11, 3:1 against everything
    # adjacent.
    ('border-strong', 'bg', UI, 'input border against the page'),
    ('border-strong', 'surface', UI, 'input border on a card'),
    ('border-strong', 'surface-soft', UI, 'input border on a soft panel'),
    ('danger-border', 'bg', UI, 'invalid input border against the page'),
    ('danger-border', 'surface', UI, 'invalid input border on a card'),
    ('ring', 'bg', UI, 'focus ring against the page'),
    ('ring', 'surface', UI, 'focus ring on a card'),
    ('ring', 'surface-soft', UI, 'focus ring on a soft panel'),
    ('ring', 'surface-sunken', UI, 'focus ring on a sunken panel'),
    # The countdown is a meaningful graphic, so 3:1 against its track.
    ('timer-high', 'surface-sunken', UI, 'countdown, plenty of time'),
    ('timer-mid', 'surface-sunken', UI, 'countdown, running down'),
    ('timer-low', 'surface-sunken', UI, 'countdown, last seconds'),
]


def check(mode: str, roles: dict) -> list:
    print(f'\n=== {mode} ===')
    failures = []

    for fg, bg, threshold, what in PAIRS:
        ratio = contrast(roles[fg], roles[bg])
        ok = ratio >= threshold
        mark = ' ' if ok else 'X'
        print(
            f'  {mark} {ratio:5.2f}:1  (needs {threshold}) '
            f'{fg} on {bg}  {roles[fg]} / {roles[bg]}   {what}'
        )
        if not ok:
            failures.append(
                f'{mode}: {fg} on {bg} is {ratio:.2f}:1, needs {threshold}:1 -- {what} '
                f'({roles[fg]} on {roles[bg]})'
            )

    return failures


if __name__ == '__main__':
    failures = check('paper', PAPER) + check('night', NIGHT)

    print('\n' + '=' * 72)
    if failures:
        print(f'FAIL -- {len(failures)} pair(s) miss their threshold:\n')
        for f in failures:
            print('  ' + f)
        sys.exit(1)

    print(f'PASS -- all {len(PAIRS) * 2} measured pairs meet WCAG 2 AA.')

    with open(HERE / 'roles.json', 'w', encoding='utf-8') as handle:
        json.dump({'paper': PAPER, 'night': NIGHT}, handle, indent=2)
    print('wrote roles.json')
