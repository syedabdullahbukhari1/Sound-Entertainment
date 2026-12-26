"""Dev-only generator: original instrumental previews for the SOUND catalogue.

Every track is synthesized from scratch with numpy (no samples, no third-party
audio) and encoded as a small MP3 preview under assets/media/audio/.
Run from the project root: python tools/generate_previews.py
"""
from __future__ import annotations

import subprocess
from pathlib import Path

import imageio_ffmpeg
import numpy as np
import soundfile as sf

FFMPEG = imageio_ffmpeg.get_ffmpeg_exe()

ROOT = Path(__file__).resolve().parent.parent
OUT = ROOT / "assets" / "media" / "audio"
OUT.mkdir(parents=True, exist_ok=True)

SR = 44100
DURATION = 24.0
TAU = 2.0 * np.pi

# slug: (bpm, chords as MIDI notes, step pattern, step_beats, drums, colour)
TRACKS = {
    "after-hours": (82, [[57, 60, 64, 67], [53, 57, 60, 64], [48, 52, 55, 59], [55, 59, 62, 66]], [0, 2, 1, 3, 2, 1, 3, 2], 0.5, 1, "warm"),
    "static-bloom": (96, [[50, 57, 60, 64], [50, 57, 62, 65], [48, 55, 59, 62], [48, 55, 60, 64]], [0, 1, 2, 1, 3, 2, 1, 2], 0.5, 2, "glass"),
    "low-tide": (104, [[55, 59, 62, 67], [52, 55, 59, 64], [48, 52, 55, 60], [50, 54, 57, 62]], [0, 2, 3, 2, 1, 2, 3, 2], 0.5, 2, "bright"),
    "concrete-hymn": (110, [[52, 55, 59, 64], [52, 55, 60, 64], [50, 53, 57, 62], [48, 52, 55, 60]], [0, 0, 2, 0, 3, 2, 1, 2], 0.5, 2, "dark"),
    "soft-focus": (78, [[53, 57, 60, 64], [50, 53, 57, 60], [46, 50, 53, 57], [48, 52, 55, 60]], [0, 2, 1, 3, 1, 2, 0, 2], 0.5, 0, "bell"),
    "northern-lines": (88, [[48, 52, 55, 60], [45, 48, 52, 57], [41, 45, 48, 53], [43, 47, 50, 55]], [0, 1, 2, 3, 2, 1, 2, 3], 0.5, 0, "wood"),
    "paper-sky": (70, [[50, 54, 57, 61], [47, 50, 54, 57], [43, 47, 50, 54], [45, 49, 52, 57]], [0, 2, 3, 1, 2, 1, 3, 2], 1.0, 0, "bell"),
    "every-quiet-thing": (72, [[47, 50, 54, 59], [43, 47, 50, 54], [50, 54, 57, 62], [45, 49, 52, 57]], [0, 2, 1, 3, 2, 1, 2, 0], 0.5, 0, "wood"),
    "signal-fires": (102, [[57, 61, 64, 69], [54, 57, 61, 66], [50, 54, 57, 62], [52, 56, 59, 64]], [0, 1, 2, 3, 1, 2, 3, 2], 0.5, 2, "bright"),
    "night-swimmer": (118, [[48, 51, 55, 58], [44, 48, 51, 55], [51, 55, 58, 63], [46, 50, 53, 58]], [0, 2, 0, 3, 1, 2, 0, 2], 0.25, 2, "dark"),
    "held-light": (80, [[51, 55, 58, 62], [48, 51, 55, 60], [44, 48, 51, 55], [46, 50, 53, 58]], [0, 2, 1, 3, 2, 0, 1, 2], 0.5, 0, "glass"),
    "winter-rooms": (84, [[52, 55, 59, 64], [48, 52, 55, 60], [45, 48, 52, 57], [50, 54, 57, 62]], [0, 1, 2, 3, 2, 0, 1, 2], 0.5, 0, "wood"),
    "half-light": (90, [[57, 60, 64, 67], [55, 59, 62, 67], [53, 57, 60, 64], [52, 55, 60, 64]], [0, 2, 1, 2, 3, 2, 1, 2], 0.5, 1, "warm"),
}


def hz(midi: float) -> float:
    return 440.0 * 2.0 ** ((midi - 69) / 12.0)


def add(buf: np.ndarray, start: float, sig: np.ndarray, pan: float = 0.0) -> None:
    i0 = int(start * SR)
    if i0 >= len(buf):
        return
    i1 = min(len(buf), i0 + len(sig))
    left = np.sqrt((1.0 - pan) / 2.0)
    right = np.sqrt((1.0 + pan) / 2.0)
    buf[i0:i1, 0] += sig[: i1 - i0] * left
    buf[i0:i1, 1] += sig[: i1 - i0] * right


def pad_voice(freq: float, length: float, detune_cents: float = 0.0, breath: float = 0.35) -> np.ndarray:
    n = int(length * SR)
    t = np.arange(n, dtype=np.float32) / SR
    f = freq * 2.0 ** (detune_cents / 1200.0)
    vibrato = 1.0 + 0.0018 * np.sin(TAU * 0.21 * t + freq)
    phase = np.cumsum(TAU * f * vibrato / SR)
    sig = np.zeros(n, dtype=np.float32)
    for h, amp in ((1, 1.0), (2, breath), (3, breath * 0.34), (4, breath * 0.16)):
        sig += (amp / (h ** 1.1)) * np.sin(phase * h + h * 0.7)
    attack = min(0.55, length * 0.3)
    release = min(0.95, length * 0.42)
    env = np.ones(n, dtype=np.float32)
    na, nr = int(attack * SR), int(release * SR)
    env[:na] = np.sin(np.linspace(0, np.pi / 2, na, dtype=np.float32)) ** 2
    env[-nr:] = np.cos(np.linspace(0, np.pi / 2, nr, dtype=np.float32)) ** 2
    return sig * env


def key_voice(freq: float, length: float, colour: str, vel: float = 1.0) -> np.ndarray:
    n = int(length * SR)
    t = np.arange(n, dtype=np.float32) / SR
    phase = TAU * freq * t
    if colour == "glass":
        sig = np.sin(phase) + 0.45 * np.sin(2.0 * phase) + 0.2 * np.sin(3.0 * phase) + 0.12 * np.sin(5.01 * phase)
        decay = 5.5
    elif colour == "bell":
        sig = np.sin(phase) + 0.3 * np.sin(2.76 * phase) + 0.16 * np.sin(5.4 * phase)
        decay = 3.2
    elif colour == "wood":
        sig = np.sin(phase) + 0.55 * np.sin(2.0 * phase) * np.exp(-18 * t) + 0.2 * np.sin(3.0 * phase) * np.exp(-26 * t)
        decay = 8.5
    elif colour == "bright":
        sig = np.sin(phase) + 0.4 * np.sin(2.0 * phase) + 0.18 * np.sin(3.0 * phase) + 0.08 * np.sin(4.0 * phase)
        decay = 7.0
    elif colour == "dark":
        sig = np.tanh(1.8 * (np.sin(phase) + 0.3 * np.sin(2.0 * phase)))
        decay = 6.0
    else:  # warm
        sig = np.sin(phase) + 0.28 * np.sin(2.0 * phase) + 0.1 * np.sin(3.0 * phase)
        decay = 5.0
    env = np.exp(-decay * t) * np.minimum(t / 0.004, 1.0)
    return (sig * env * vel * 0.5).astype(np.float32)


def bass_voice(freq: float, length: float) -> np.ndarray:
    n = int(length * SR)
    t = np.arange(n, dtype=np.float32) / SR
    phase = TAU * freq * t
    sig = np.sin(phase) + 0.22 * np.sin(2.0 * phase)
    env = np.minimum(t / 0.012, 1.0) * np.exp(-1.4 * t)
    tail = min(n, int(0.08 * SR))
    env[-tail:] *= np.linspace(1, 0, tail, dtype=np.float32)
    return (sig * env).astype(np.float32)


def kick_voice(level: float = 1.0) -> np.ndarray:
    n = int(0.34 * SR)
    t = np.arange(n, dtype=np.float32) / SR
    f = 46.0 + 74.0 * np.exp(-36.0 * t)
    phase = np.cumsum(TAU * f / SR)
    return (np.sin(phase) * np.exp(-11.0 * t) * level).astype(np.float32)


def noise_voice(length: float, decay: float, soften: float = 0.0, seed: int = 0) -> np.ndarray:
    rng = np.random.default_rng(seed)
    n = int(length * SR)
    t = np.arange(n, dtype=np.float32) / SR
    noise = rng.standard_normal(n).astype(np.float32)
    if soften > 0:
        k = max(1, int(soften))
        noise = np.convolve(noise, np.ones(k, dtype=np.float32) / k, mode="same")
    env = np.exp(-decay * t) * np.minimum(t / 0.002, 1.0)
    return (noise * env).astype(np.float32)


def build(slug: str) -> None:
    bpm, chords, pattern, step_beats, drums, colour = TRACKS[slug]
    beat = 60.0 / bpm
    bar = beat * 4.0
    rng = np.random.default_rng(abs(hash(slug)) % (2**32))
    n = int(DURATION * SR)
    pad_bus = np.zeros((n, 2), dtype=np.float32)
    key_bus = np.zeros((n, 2), dtype=np.float32)
    bass_bus = np.zeros((n, 2), dtype=np.float32)
    drum_bus = np.zeros((n, 2), dtype=np.float32)
    tex_bus = np.zeros((n, 2), dtype=np.float32)

    bars = int(np.ceil(DURATION / bar))
    for b in range(bars):
        chord = chords[b % len(chords)]
        start = b * bar
        # Pad bed: detuned pair per chord tone.
        for i, note in enumerate(chord):
            f = hz(note)
            add(pad_bus, start, pad_voice(f, bar * 1.06, -5.5, 0.32) * 0.10, pan=-0.35 + 0.23 * i)
            add(pad_bus, start, pad_voice(f, bar * 1.06, 6.0, 0.32) * 0.10, pan=0.35 - 0.23 * i)
        # High air pad an octave above the root.
        add(pad_bus, start, pad_voice(hz(chord[0] + 24), bar, 3.0, 0.12) * 0.045, pan=0.1)

        # Keys / pluck pattern.
        steps = int(round(4.0 / step_beats))
        for s in range(steps):
            step_time = start + s * step_beats * beat
            if step_time > DURATION - 1.0:
                break
            idx = pattern[s % len(pattern)]
            note = chord[idx % len(chord)]
            if (s // len(pattern)) % 2 == 1:
                note += 12
            vel = 0.82 + 0.18 * rng.random()
            if colour in ("bell", "wood") and s % 2 == 1:
                vel *= 0.55
            length = max(step_beats * beat * 2.6, 0.6)
            add(key_bus, step_time, key_voice(hz(note + 12), length, colour, vel), pan=(-0.38 if s % 2 == 0 else 0.38))

        # Bass: root on beat 1 and a soft pulse later in the bar.
        root = hz(chord[0] - 12)
        add(bass_bus, start, bass_voice(root, beat * 1.9) * 0.44, pan=0.0)
        if drums >= 1:
            add(bass_bus, start + beat * 2.5, bass_voice(root, beat * 1.1) * 0.30, pan=0.0)
        if drums == 2:
            add(bass_bus, start + beat * 1.5, bass_voice(root * 2.0, beat * 0.4) * 0.14, pan=0.0)

        # Percussion.
        if drums >= 1:
            for kb in (0.0, 2.5) if drums == 1 else (0.0, 1.5, 2.5, 3.5):
                if b == 0 and kb == 0.0:
                    continue
                add(drum_bus, start + kb * beat, kick_voice(0.50 if kb == 0.0 else 0.34), pan=0.0)
            for sb in (1.0, 3.0):
                add(drum_bus, start + sb * beat, noise_voice(0.22, 19.0, 2.0, seed=b * 11 + int(sb * 10)) * 0.085, pan=0.06)
            hats = 0.5 if drums == 1 else 0.25
            k = 0
            while k * hats < 4.0:
                if k > 0:
                    add(drum_bus, start + k * hats * beat, noise_voice(0.055, 72.0, 0.0, seed=b * 37 + k) * (0.032 if k % 2 else 0.022), pan=-0.22 if k % 2 else 0.22)
                k += 1
        else:
            # A felted, very soft pulse for the ambient pieces.
            for kb in (0.0, 2.75):
                if b == 0 and kb == 0.0:
                    continue
                add(drum_bus, start + kb * beat, kick_voice(0.16), pan=0.0)

        # Air texture: slowly rising filtered noise each two bars.
        if b % 2 == 0:
            swell = noise_voice(bar * 2.1, 1.1, 36.0, seed=500 + b)
            tsw = np.arange(len(swell), dtype=np.float32) / SR / (bar * 2.1)
            swell *= np.sin(np.clip(tsw, 0, 1) * np.pi) ** 1.2
            add(tex_bus, start, swell * 0.022, pan=0.0)

    # Tape-style echo on the keys.
    for d, gain in ((3, 0.28), (6, 0.14), (9, 0.07)):
        shift = int(d * step_beats * beat * SR)
        if shift < n:
            key_bus[shift:] += key_bus[:-shift] * gain

    # Sidechain-style pump on pads for beat-driven pieces.
    if drums >= 1:
        t = np.arange(n, dtype=np.float32) / SR
        phase = (t / beat) % 1.0
        pump = 0.78 + 0.22 * np.minimum(phase / 0.22, 1.0)
        pad_bus *= pump[:, None]

    mix = pad_bus * 0.86 + key_bus * 0.94 + bass_bus * 0.82 + drum_bus * 0.92 + tex_bus
    mix = np.tanh(mix * 1.15) / np.tanh(1.15)

    fade_in = int(0.12 * SR)
    fade_out = int(1.8 * SR)
    mix[:fade_in] *= np.linspace(0, 1, fade_in, dtype=np.float32)[:, None]
    mix[-fade_out:] *= (np.cos(np.linspace(0, np.pi / 2, fade_out, dtype=np.float32)) ** 2)[:, None]
    peak = float(np.max(np.abs(mix))) or 1.0
    mix = (mix / peak * 0.88).astype(np.float32)

    wav_path = OUT / f".{slug}.wav"
    path = OUT / f"{slug}.mp3"
    sf.write(wav_path, mix, SR, subtype="PCM_16")
    subprocess.run(
        [FFMPEG, "-y", "-hide_banner", "-loglevel", "error", "-i", str(wav_path), "-codec:a", "libmp3lame", "-b:a", "112k", str(path)],
        check=True,
    )
    wav_path.unlink(missing_ok=True)
    print(f"{slug:20s} {path.stat().st_size / 1024:6.0f} KB  bpm={bpm} drums={drums} colour={colour}")


if __name__ == "__main__":
    for name in TRACKS:
        build(name)
    print("Done.")
