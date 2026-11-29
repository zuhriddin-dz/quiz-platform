"""Build the quiz platform's ramps, then measure every pair they produce.

Why the ramps changed shape from the old system:

The old one had ONE accent hue (amber) carrying the brand, the primary action
AND the draining countdown timer. That is three jobs for one colour, and it
forced two bad consequences the old app.css admits to in comments: there was
"deliberately NO warning ramp" because amber was already taken, and the
draining timer -- the most urgent thing on screen -- rendered in exactly the
colour of a button.

So: the accent moves to a cold hue, which also separates it from the warm
paper background it sits on, and the warm end of the spectrum is freed for
what it is actually good at -- attention and urgency.
"""

import pathlib
import sys

HERE = pathlib.Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))

from color import contrast, hex_to_oklch, max_chroma, oklch_to_hex  # noqa: E402

# Lightness schedule, in OKLCH L. Finer at the light end (0.030-0.060 between
# steps) than mid-ramp (0.075-0.100), because light backgrounds need finer
# distinctions and the old even spacing left too few usable pale steps.
STEPS = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950]

L = {
    50: 0.985,
    100: 0.955,
    200: 0.915,
    300: 0.855,
    400: 0.760,
    500: 0.660,
    600: 0.575,
    700: 0.490,
    800: 0.410,
    900: 0.335,
    950: 0.235,
}

# Chroma, mid-peaked, as a proportion of each hue's OWN peak rather than a
# copied absolute. A saturated amber and a saturated indigo are not equally far
# from grey and no notation makes them so; copying one chroma number across
# hues is what makes a warning colour look weak beside a danger one.
CHROMA_BELL = {
    50: 0.09,
    100: 0.14,
    200: 0.24,
    300: 0.40,
    400: 0.62,
    500: 0.80,
    600: 1.00,
    700: 0.92,
    800: 0.78,
    900: 0.60,
    950: 0.40,
}

# The bell alone is not enough at the light end. sRGB can barely hold any
# chroma near L=0.985, so a small fraction of a small maximum rounds to
# nothing in 8-bit hex -- the first attempt produced indigo-50 and red-50 both
# exactly #fafafa, which makes a "subtle tinted surface" a plain grey and two
# ramps indistinguishable where they are used most. Taking most of whatever
# chroma IS available there keeps the tint visible while absolute chroma still
# peaks mid-ramp, which is what the ramp rule is about.
GAMUT_SHARE = 0.92

HUES = {
    # Brand, primary action, focus ring. Cold, so it separates from the warm
    # paper background instead of blending into it the way amber did.
    'indigo': 274.0,
    # Attention, not yet failure: "not ready to publish", and the middle of the
    # countdown. One meaning, two places that mean the same thing.
    'amber': 75.0,
    # A passed run, a published quiz.
    'green': 152.0,
    # A failed run, a destructive action, the last seconds of the timer.
    'red': 25.0,
}

# The neutral is warm on purpose -- this is a reading product and the paper
# feel suits it. Chroma is a flat trace rather than a proportion: a neutral
# that peaks mid-ramp stops being a neutral.
NEUTRAL_HUE = 70.0
NEUTRAL_CHROMA = {
    50: 0.004,
    100: 0.006,
    200: 0.008,
    300: 0.009,
    400: 0.010,
    500: 0.010,
    600: 0.009,
    700: 0.008,
    800: 0.009,
    900: 0.010,
    950: 0.010,
}

# The play surface needs its own dark neutral. Reversing the warm ramp gives
# brown; a cold dark reads as a screen rather than as unlit paper, and the
# contrast between the two moods is the thing players remember.
SHADE_HUE = 282.0
SHADE = {
    950: (0.165, 0.012),
    900: (0.215, 0.014),
    800: (0.268, 0.016),
    700: (0.330, 0.018),
    600: (0.591, 0.018),
    400: (0.730, 0.014),
    100: (0.955, 0.006),
}


def ramp(hue: float) -> dict:
    # The hue's own peak, measured at the solid-fill step's lightness.
    peak = max_chroma(L[600], hue)

    out = {}
    for step in STEPS:
        lightness = L[step]
        chroma = min(peak * CHROMA_BELL[step], max_chroma(lightness, hue) * GAMUT_SHARE)
        out[step] = oklch_to_hex(lightness, chroma, hue)
    return out


def neutral_ramp() -> dict:
    return {
        step: oklch_to_hex(L[step], NEUTRAL_CHROMA[step], NEUTRAL_HUE) for step in STEPS
    }


def shade_ramp() -> dict:
    return {
        step: oklch_to_hex(lightness, chroma, SHADE_HUE)
        for step, (lightness, chroma) in SHADE.items()
    }


def check_ramp(name: str, values: dict) -> list:
    """The ramp properties from the skill, checked rather than assumed."""
    problems = []
    ordered = sorted(values, key=lambda s: -L[s] if s in L else -SHADE[s][0])
    lightnesses = [hex_to_oklch(values[s])[0] for s in ordered]
    hues = [hex_to_oklch(values[s]) for s in ordered]

    for i in range(len(ordered) - 1):
        delta = lightnesses[i] - lightnesses[i + 1]
        if delta < 0.025:
            problems.append(
                f'{name} {ordered[i]}->{ordered[i + 1]}: only {delta:.3f} apart in L'
            )

    # Hue constant end to end, ignoring steps too near-grey for hue to mean
    # anything. The cutoff is 0.02 rather than 0.01 because 8-bit hex cannot
    # represent hue precisely at very low chroma: on a near-black at C=0.012,
    # one step of R or B moves the measured hue several degrees, so a "wander"
    # down there is quantisation, not a wandering ramp.
    coloured = [h for (_, c, h) in hues if c > 0.02]
    if coloured:
        spread = max(coloured) - min(coloured)
        if spread > 4.0:
            problems.append(f'{name}: hue wanders {spread:.1f} degrees across the ramp')

    return problems


if __name__ == '__main__':
    ramps = {'neutral': neutral_ramp(), 'shade': shade_ramp()}
    for name, hue in HUES.items():
        ramps[name] = ramp(hue)

    problems = []
    for name, values in ramps.items():
        print(f'\n--- {name}')
        for step in sorted(values, key=lambda s: (L.get(s) or SHADE[s][0]), reverse=True):
            lightness, chroma, hue = hex_to_oklch(values[step])
            print(f'  {step:>3}  {values[step]}   L={lightness:.3f}  C={chroma:.3f}  h={hue:6.1f}')
        problems += check_ramp(name, values)

    print('\n=== ramp property checks ===')
    if problems:
        for p in problems:
            print('  FAIL ' + p)
    else:
        print('  all ramps: steady lightness, constant hue, no collapsed neighbours')

    import json

    with open(HERE / 'ramps.json', 'w', encoding='utf-8') as handle:
        json.dump(ramps, handle, indent=2)
    print('\nwrote ramps.json')
