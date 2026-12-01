"""Generate the game sounds (R10.2) into public/sounds/.

Synthesised rather than sourced: nothing is downloaded from an untrusted
place, and there is no licence to track in a public repository.

WAV rather than MP3 because no encoder exists in this toolchain — no ffmpeg,
lame or sox. Every browser plays WAV. Everything is mono at 22.05 kHz.

Standard library only, no numpy: this script lives in the repository, and
regenerating a sound should not require installing anything.

    python docs/design/make_sounds.py             # write win.wav and fail.wav
    python docs/design/make_sounds.py --previews  # also write every variant

There are TWO sounds, both one-shots at the END of a run: `win` at half marks
or above, `fail` below. There is deliberately no background loop -- a bed
playing under a 40-second run competes with the player's own reading, and the
stings are what actually mark the moment.

The loop variants below are kept because they cost nothing to keep and the
seam logic they exercise is the hard part. Nothing writes them unless you pass
--previews.

THE LOOP SEAM IS THE ONE HARD REQUIREMENT. A loop that does not wrap cleanly
clicks every few seconds, which is far more noticeable than any flaw in the
tone. There are two ways to get there, and each variant uses one:

  phase-matched   every frequency completes a whole number of cycles across
                  the clip and the envelope is periodic, so the waveform is
                  still mid-swing at the wrap and simply continues
  silence-ended   the clip begins and ends at zero amplitude, so the wrap is
                  silence meeting silence

`seam_report` checks whichever applies and prints the verdict.
"""

import array
import math
import pathlib
import sys
import wave

RATE = 22_050
OUT = pathlib.Path(__file__).resolve().parents[2] / 'public' / 'sounds'


# --------------------------------------------------------------------- output


def write(name: str, samples: list[float]) -> None:
    """Write mono 16-bit PCM, normalised so nothing clips."""
    peak = max(abs(v) for v in samples) or 1.0
    pcm = array.array('h', (int(v / peak * 0.85 * 32767) for v in samples))

    path = OUT / name
    with wave.open(str(path), 'wb') as f:
        f.setnchannels(1)
        f.setsampwidth(2)
        f.setframerate(RATE)
        f.writeframes(pcm.tobytes())

    print(f'  {name:26s} {len(samples) / RATE:4.2f}s  {path.stat().st_size / 1024:6.1f} KB')


# ---------------------------------------------------------------- ingredients


def note(
    frequency: float,
    seconds: float,
    decay: float,
    harmonics: tuple[float, ...] = (1.0, 0.3),
    detune: float = 0.0,
) -> list[float]:
    """One enveloped tone that starts and ends at silence.

    The 4ms attack kills the click a hard start makes; the tail fade
    guarantees the note reaches zero rather than merely getting small.
    """
    length = int(RATE * seconds)
    out = []

    for i in range(length):
        t = i / RATE
        envelope = math.exp(-t * decay) * min(1.0, t / 0.004)

        value = 0.0
        for index, level in enumerate(harmonics, start=1):
            value += level * math.sin(2 * math.pi * frequency * index * t)
        if detune:
            value += 0.4 * math.sin(2 * math.pi * frequency * (1 + detune) * t)

        out.append(value * envelope)

    tail = min(int(RATE * 0.01), length)
    for i in range(tail):
        out[length - tail + i] *= 1.0 - (i + 1) / tail

    return out


def mix(into: list[float], source: list[float], at_seconds: float, wrap: bool = False) -> None:
    """Add `source` into `into` at a time offset.

    `wrap` matters for loops. A note starting near the end has a tail that
    runs past it, and truncating that tail leaves a note cut off mid-swing --
    a click, every time round. Wrapping the tail into the start of the buffer
    is what actually happens when the clip loops, so the seam is correct by
    construction.
    """
    at = int(RATE * at_seconds)

    for i, v in enumerate(source):
        index = at + i
        if index >= len(into):
            if not wrap:
                break
            index %= len(into)
        into[index] += v


# -------------------------------------------------------------- loop variants


def loop_ticking(seconds: int = 8) -> list[float]:
    """A clock. Sparse, tense, unmistakably a timer.

    Silence-ended: every tick is an enveloped click and nothing sustains.
    """
    out = [0.0] * (RATE * seconds)

    # Two beats a second, alternating pitch so it reads as tick-TOCK.
    for beat in range(seconds * 2):
        high = beat % 2 == 0
        mix(out, note(1_400 if high else 900, 0.07, decay=55, harmonics=(1.0, 0.5, 0.2)), beat * 0.5, wrap=True)
        # A soft thud under every other tick, for weight.
        if high:
            mix(out, note(70, 0.18, decay=14, harmonics=(1.0, 0.25)), beat * 0.5, wrap=True)

    return [v * 0.55 for v in out]


def loop_driving(seconds: int = 8) -> list[float]:
    """A running arpeggio over a pulsing bass. Game-show energy.

    A minor pentatonic, so it reads as urgent rather than cheerful — which is
    what a countdown wants. Silence-ended: every element is an enveloped note.
    """
    out = [0.0] * (RATE * seconds)

    steps = [220.00, 261.63, 293.66, 329.63, 392.00, 329.63, 293.66, 261.63]
    step_seconds = 0.25  # 8 notes a bar at 120 bpm

    for index in range(int(seconds / step_seconds)):
        frequency = steps[index % len(steps)]
        mix(out, note(frequency, 0.26, decay=11, harmonics=(1.0, 0.22, 0.06)), index * step_seconds, wrap=True)

        # Bass on every other step: a four-to-the-floor pulse.
        if index % 2 == 0:
            mix(out, note(110.0, 0.30, decay=9, harmonics=(1.0, 0.3)), index * step_seconds, wrap=True)

    return [v * 0.45 for v in out]


def loop_warm(seconds: int = 8) -> list[float]:
    """A soft mid-range pad that breathes. Present but not pushy.

    Phase-matched, so every frequency is chosen to complete whole cycles in
    eight seconds: 220 x 8 = 1760, 330 x 8 = 2640, 440 x 8 = 3520, 110 x 8 =
    880, and the breath at 0.5 Hz gives 4.
    """
    out = []

    for i in range(RATE * seconds):
        t = i / RATE

        pad = (
            0.50 * math.sin(2 * math.pi * 220 * t)
            + 0.30 * math.sin(2 * math.pi * 330 * t)
            + 0.14 * math.sin(2 * math.pi * 440 * t)
        )

        breath = 0.55 + 0.45 * math.sin(2 * math.pi * 0.5 * t - math.pi / 2)
        floor = 0.18 * math.sin(2 * math.pi * 110 * t)

        out.append((pad * breath + floor) * 0.42)

    return out


# ------------------------------------------------------------------ one-shots


def win_bright() -> list[float]:
    """Rising major arpeggio with a sparkle on top. Clearly a good outcome."""
    out = [0.0] * int(RATE * 0.75)

    for index, frequency in enumerate((523.25, 659.25, 783.99, 1_046.50)):
        mix(out, note(frequency, 0.45, decay=7.5, harmonics=(1.0, 0.35, 0.12)), index * 0.075)

    # A high shimmer landing with the last note.
    mix(out, note(2_093.0, 0.35, decay=12, harmonics=(1.0, 0.2)), 0.225)

    return [v * 0.55 for v in out]


def fail_soft() -> list[float]:
    """Two notes down, rounded rather than sour.

    An earlier version detuned these for dissonance, which is harsh after a
    run that already felt bad. A plain minor third down reads as "not this
    time" rather than as a buzzer.
    """
    out = [0.0] * int(RATE * 0.6)

    mix(out, note(329.63, 0.35, decay=8, harmonics=(1.0, 0.18)), 0.0)
    mix(out, note(261.63, 0.45, decay=6, harmonics=(1.0, 0.18)), 0.13)

    return [v * 0.5 for v in out]


# ----------------------------------------------------------------- seam check


def seam_report(name: str, samples: list[float]) -> None:
    """Whether the loop point would be audible."""
    first, last = samples[0], samples[-1]
    quiet = 0.002

    if abs(first) < quiet and abs(last) < quiet:
        print(f'  {name:9s} silence-ended, ends at {abs(last):.4f} -> continuous')

        return

    wrap = abs(first - last)
    natural = abs(samples[1] - samples[0]) or 1e-9
    ratio = wrap / natural
    verdict = 'continuous' if ratio <= 2.5 else 'AUDIBLE CLICK, fix the cycle counts'
    print(f'  {name:9s} phase-matched, wrap {wrap:.5f} vs natural {natural:.5f} = {ratio:.2f}x -> {verdict}')


LOOPS = {'ticking': loop_ticking, 'driving': loop_driving, 'warm': loop_warm}

# Which loop ships as game-loop.wav.
CHOSEN = 'driving'

if __name__ == '__main__':
    OUT.mkdir(parents=True, exist_ok=True)
    previews = '--previews' in sys.argv

    print('writing:')
    write('win.wav', win_bright())
    write('fail.wav', fail_soft())

    if previews:
        for name, build in LOOPS.items():
            write(f'preview-loop-{name}.wav', build())

    print('\nloop seams:')
    for name, build in LOOPS.items():
        seam_report(name, build())
