"""OKLCH <-> sRGB conversion, gamut checking and WCAG 2 contrast.

Stands in for culori/colorjs, which are not installed here. Every published
matrix below is from the OKLab specification; `selftest()` checks the
implementation against independently published values before any of it is
trusted to produce a palette.
"""

import math

# ---------------------------------------------------------------- sRGB <-> linear


def srgb_to_linear(c: float) -> float:
    return c / 12.92 if c <= 0.04045 else ((c + 0.055) / 1.055) ** 2.4


def linear_to_srgb(c: float) -> float:
    return c * 12.92 if c <= 0.0031308 else 1.055 * (c ** (1 / 2.4)) - 0.055


# ---------------------------------------------------------------- linear <-> OKLab

_LMS_FROM_LINEAR = (
    (0.4122214708, 0.5363325363, 0.0514459929),
    (0.2119034982, 0.6806995451, 0.1073969566),
    (0.0883024619, 0.2817188376, 0.6299787005),
)

_LAB_FROM_LMS = (
    (0.2104542553, 0.7936177850, -0.0040720468),
    (1.9779984951, -2.4285922050, 0.4505937099),
    (0.0259040371, 0.7827717662, -0.8086757660),
)

_LMS_FROM_LAB = (
    (1.0, 0.3963377774, 0.2158037573),
    (1.0, -0.1055613458, -0.0638541728),
    (1.0, -0.0894841775, -1.2914855480),
)

_LINEAR_FROM_LMS = (
    (4.0767416621, -3.3077115913, 0.2309699292),
    (-1.2684380046, 2.6097574011, -0.3413193965),
    (-0.0041960863, -0.7034186147, 1.7076147010),
)


def _mul(matrix, v):
    return tuple(sum(row[i] * v[i] for i in range(3)) for row in matrix)


def linear_to_oklab(rgb):
    lms = _mul(_LMS_FROM_LINEAR, rgb)
    # Cube root, sign-preserving so slightly-negative channels do not blow up.
    lms_ = tuple(math.copysign(abs(c) ** (1 / 3), c) for c in lms)
    return _mul(_LAB_FROM_LMS, lms_)


def oklab_to_linear(lab):
    lms_ = _mul(_LMS_FROM_LAB, lab)
    lms = tuple(c**3 for c in lms_)
    return _mul(_LINEAR_FROM_LMS, lms)


# ---------------------------------------------------------------- public API


def hex_to_rgb(value: str):
    value = value.lstrip('#')
    return tuple(int(value[i : i + 2], 16) / 255 for i in (0, 2, 4))


def rgb_to_hex(rgb):
    return '#' + ''.join(f'{round(max(0.0, min(1.0, c)) * 255):02x}' for c in rgb)


def hex_to_oklch(value: str):
    rgb = hex_to_rgb(value)
    lab = linear_to_oklab(tuple(srgb_to_linear(c) for c in rgb))
    L, a, b = lab
    C = math.hypot(a, b)
    h = math.degrees(math.atan2(b, a)) % 360
    return L, C, h


def oklch_to_rgb(L: float, C: float, h: float):
    a = C * math.cos(math.radians(h))
    b = C * math.sin(math.radians(h))
    linear = oklab_to_linear((L, a, b))
    return tuple(linear_to_srgb(c) for c in linear)


def in_gamut(L: float, C: float, h: float, tol: float = 1e-4) -> bool:
    return all(-tol <= c <= 1 + tol for c in oklch_to_rgb(L, C, h))


def oklch_to_hex(L: float, C: float, h: float, clamp_chroma: bool = True) -> str:
    """Emit sRGB hex, reducing chroma until the colour is renderable.

    Reducing chroma rather than lightness is deliberate: lightness is the
    channel contrast responds to, so it must survive gamut mapping intact.
    """
    if clamp_chroma and not in_gamut(L, C, h):
        lo, hi = 0.0, C
        for _ in range(40):
            mid = (lo + hi) / 2
            if in_gamut(L, mid, h):
                lo = mid
            else:
                hi = mid
        C = lo
    return rgb_to_hex(oklch_to_rgb(L, C, h))


def max_chroma(L: float, h: float) -> float:
    """The most vivid renderable chroma at this lightness and hue."""
    lo, hi = 0.0, 0.5
    for _ in range(40):
        mid = (lo + hi) / 2
        if in_gamut(L, mid, h):
            lo = mid
        else:
            hi = mid
    return lo


# ---------------------------------------------------------------- WCAG 2 contrast


def relative_luminance(value: str) -> float:
    r, g, b = (srgb_to_linear(c) for c in hex_to_rgb(value))
    return 0.2126 * r + 0.7152 * g + 0.0722 * b


def contrast(fg: str, bg: str) -> float:
    a, b = relative_luminance(fg), relative_luminance(bg)
    lighter, darker = max(a, b), min(a, b)
    return (lighter + 0.05) / (darker + 0.05)


# ---------------------------------------------------------------- self-test


def selftest() -> None:
    """Check this implementation against independently published values."""
    failures = []

    def near(label, got, want, tol):
        if abs(got - want) > tol:
            failures.append(f'{label}: got {got:.4f}, expected {want:.4f} (+/-{tol})')

    # OKLab spec: sRGB white is L=1, black is L=0, both achromatic.
    near('white L', hex_to_oklch('#ffffff')[0], 1.0, 0.002)
    near('white C', hex_to_oklch('#ffffff')[1], 0.0, 0.002)
    near('black L', hex_to_oklch('#000000')[0], 0.0, 0.002)

    # Published OKLCH values for two Tailwind v3 primitives.
    L, C, h = hex_to_oklch('#3b82f6')  # blue-500
    near('blue-500 L', L, 0.6231, 0.004)
    near('blue-500 C', C, 0.1880, 0.004)
    near('blue-500 h', h, 259.8, 1.0)

    L, C, h = hex_to_oklch('#ef4444')  # red-500
    near('red-500 L', L, 0.6368, 0.004)
    near('red-500 h', h, 25.3, 1.0)

    # Round-trip: hex -> OKLCH -> hex must be lossless to the nearest byte.
    for sample in ('#fbbf24', '#1c1917', '#0c0c0e', '#4ade80', '#92400e', '#7f8ea3'):
        back = oklch_to_hex(*hex_to_oklch(sample), clamp_chroma=False)
        if back != sample:
            failures.append(f'round-trip {sample} -> {back}')

    # WCAG 2: the two values every implementation is checked against.
    near('black on white', contrast('#000000', '#ffffff'), 21.0, 0.01)
    near('#767676 on white', contrast('#767676', '#ffffff'), 4.54, 0.02)

    if failures:
        raise SystemExit('COLOR MATH SELFTEST FAILED:\n  ' + '\n  '.join(failures))

    print('color math selftest: PASS (OKLab spec anchors, 2 published ramps, 6 round-trips, 2 WCAG anchors)')


if __name__ == '__main__':
    selftest()
