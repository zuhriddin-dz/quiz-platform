# Design foundation tooling

The numbers in `resources/css/app.css` were computed and measured by these
scripts, not chosen by eye. They are kept so the claims in that file can be
re-checked rather than trusted.

No dependencies beyond the standard library — `culori` and `colorjs.io` are not
installed in this project, so `color.py` implements the OKLab conversions from
the specification and validates itself against published values before anything
uses it.

Run them from the project root, in this order:

```powershell
python docs/design/color.py
```

```powershell
python docs/design/palette.py
```

```powershell
python docs/design/roles.py
```

```powershell
python docs/design/check_utilities.py
```

| Script | What it does | Exits non-zero when |
| --- | --- | --- |
| `color.py` | OKLCH ↔ sRGB, gamut mapping, WCAG 2 contrast | its own maths disagrees with the OKLab spec anchors, two published Tailwind ramps, six round-trips or the two standard WCAG values |
| `palette.py` | Generates the five ramps in OKLCH and checks their shape | a ramp's lightness stepping collapses or its hue wanders |
| `roles.py` | Maps ramp steps to semantic roles and measures **every** rendered pair in both moods | any pair misses its WCAG 2 AA threshold |
| `check_utilities.py` | Resolves every utility class in `resources/js` against the tokens `app.css` defines | a class would hit Tailwind 4's "Cannot apply unknown utility class" and fail the build |

`check_utilities.py` is the one to run after any token rename. Tailwind 4 fails
the build on an unknown utility, and that has already broken this project once.
It is not a substitute for `npm run build`, which cannot run on the Windows host
here because `node_modules` was installed inside the Linux container.

## Why the palette changed

The previous system used one amber hue for the brand, the primary action **and**
the draining countdown. That cost it twice: its own comments record that there
was "deliberately NO warning ramp" because amber was spent, and the timer — the
most urgent thing on screen — rendered in exactly the colour of a button.

The accent is now indigo (hue 274), cold against the warm paper instead of
blending into it. The warm end of the spectrum is free for attention and
urgency, the countdown has its own three-stop ramp, and there is a warning role.

`roles.py` also found a failure the old system shipped: `border-strong`
measured 3.40:1 against the page background, but **2.73:1** against a soft
panel, which is a surface it is used on. The old file measured one background
and reported it as the token's contrast.
