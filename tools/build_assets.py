"""Dev-only asset builder for SOUND.

Builds the final, optimized image set from the generated originals and
Unsplash source photographs. Applies one consistent monochrome film grade.
Run from the project root: python tools/build_assets.py
"""
from __future__ import annotations

import io
import os
import sys
from pathlib import Path

import numpy as np
import requests
from PIL import Image, ImageEnhance, ImageFilter, ImageOps

ROOT = Path(__file__).resolve().parent.parent
IMG = ROOT / "assets" / "img"
CACHE = Path(os.environ.get("TEMP", "/tmp")) / "sound-src"
CACHE.mkdir(parents=True, exist_ok=True)
IMG.mkdir(parents=True, exist_ok=True)

SESSION = requests.Session()
SESSION.headers.update({"User-Agent": "Mozilla/5.0 (SOUND asset builder)"})


def fetch(photo_id: str, width: int = 1600) -> Image.Image:
    cache_file = CACHE / f"{photo_id}-{width}.jpg"
    if not cache_file.exists():
        url = f"https://images.unsplash.com/{photo_id}?auto=format&fit=max&w={width}&q=90"
        r = SESSION.get(url, timeout=45)
        r.raise_for_status()
        cache_file.write_bytes(r.content)
    return Image.open(cache_file).convert("RGB")


def load_generated(name: str) -> Image.Image:
    return Image.open(IMG / name).convert("RGB")


def crop_ratio(im: Image.Image, ratio: float, cx: float = 0.5, cy: float = 0.5, zoom: float = 1.0) -> Image.Image:
    w, h = im.size
    if w / h > ratio:
        ch = h / zoom
        cw = ch * ratio
    else:
        cw = w / zoom
        ch = cw / ratio
    left = (w - cw) * min(max(cx, 0.0), 1.0)
    top = (h - ch) * min(max(cy, 0.0), 1.0)
    return im.crop((round(left), round(top), round(left + cw), round(top + ch)))


def mono(
    im: Image.Image,
    contrast: float = 1.10,
    brightness: float = 0.96,
    grain: float = 5.0,
    vignette: float = 0.22,
    blur: float = 0.0,
    seed: int = 7,
) -> Image.Image:
    """Silver-gelatin look: neutral monochrome, soft grain, gentle vignette."""
    g = ImageOps.grayscale(im)
    g = ImageOps.autocontrast(g, cutoff=0.6)
    g = ImageEnhance.Contrast(g).enhance(contrast)
    g = ImageEnhance.Brightness(g).enhance(brightness)
    if blur:
        g = g.filter(ImageFilter.GaussianBlur(blur))

    arr = np.asarray(g, dtype=np.float32) / 255.0
    h, w = arr.shape

    if grain > 0:
        rng = np.random.default_rng(seed)
        noise = rng.normal(0.0, grain / 255.0, size=(h, w)).astype(np.float32)
        # Slightly stronger grain in midtones, like film.
        weight = 0.55 + 0.45 * np.sin(np.clip(arr, 0, 1) * np.pi)
        arr = arr + noise * weight

    if vignette > 0:
        yy, xx = np.mgrid[0:h, 0:w].astype(np.float32)
        nx = (xx / max(w - 1, 1) - 0.5) * 2
        ny = (yy / max(h - 1, 1) - 0.5) * 2
        dist = np.sqrt(nx * nx + ny * ny) / 1.414
        arr = arr * (1.0 - vignette * np.power(dist, 2.2))

    arr = np.clip(arr, 0, 1) * 255.0
    # Neutral shadows, a breath of warmth in the highlights.
    r = np.clip(arr * 1.005 + 2.0, 0, 255)
    gch = np.clip(arr * 1.0 + 1.0, 0, 255)
    b = np.clip(arr * 0.985, 0, 255)
    return Image.fromarray(np.dstack([r, gch, b]).astype(np.uint8), "RGB")


def save(im: Image.Image, name: str, quality: int = 82) -> None:
    path = IMG / name
    if im.mode != "RGB":
        im = im.convert("RGB")
    im.save(path, "JPEG", quality=quality, optimize=True, progressive=True)
    kb = path.stat().st_size / 1024
    print(f"{name:38s} {im.size[0]}x{im.size[1]}  {kb:6.0f} KB")


# ---------------------------------------------------------------------------
# 1. Generated originals (PNG payloads saved with .jpg extension) -> optimize
# ---------------------------------------------------------------------------
hero = load_generated("hero-bg.jpg")
save(hero, "hero-bg.jpg", quality=84)

g_after = load_generated("cover-after-hours.jpg")
g_bloom = load_generated("cover-static-bloom.jpg")
g_tide = load_generated("cover-low-tide.jpg")
g_arch = load_generated("cover-midnight-architecture.jpg")

for name, im in [
    ("cover-after-hours.jpg", g_after),
    ("cover-static-bloom.jpg", g_bloom),
    ("cover-low-tide.jpg", g_tide),
    ("cover-midnight-architecture.jpg", g_arch),
]:
    save(im.resize((900, 900), Image.Resampling.LANCZOS), name, quality=82)

# ---------------------------------------------------------------------------
# 2. Additional album artwork from Unsplash, film-graded
# ---------------------------------------------------------------------------
noa_src = fetch("photo-1534528741775-53994a69daeb", 1600)
save(
    mono(crop_ratio(noa_src, 1.0, 0.5, 0.42), contrast=1.08, brightness=0.92, grain=5.5, vignette=0.34, blur=0.9, seed=11).resize((900, 900), Image.Resampling.LANCZOS),
    "cover-soft-focus.jpg",
)

north_src = fetch("photo-1483728642387-6c3bdd6c93e5", 1600)
save(
    mono(crop_ratio(north_src, 1.0, 0.5, 0.55), contrast=1.18, brightness=1.0, grain=5, vignette=0.26, seed=12).resize((900, 900), Image.Resampling.LANCZOS),
    "cover-northern-lines.jpg",
)

quiet_src = fetch("photo-1503602642458-232111445657", 1600)
save(
    mono(crop_ratio(quiet_src, 1.0, 0.5, 0.45), contrast=1.12, brightness=0.96, grain=5, vignette=0.28, seed=13).resize((900, 900), Image.Resampling.LANCZOS),
    "cover-every-quiet-thing.jpg",
)

sky_src = fetch("photo-1499346030926-9a72daac6c63", 1600)
save(
    mono(crop_ratio(sky_src, 1.0, 0.5, 0.5), contrast=1.06, brightness=1.02, grain=4.5, vignette=0.24, seed=14).resize((900, 900), Image.Resampling.LANCZOS),
    "cover-paper-sky.jpg",
)

# ---------------------------------------------------------------------------
# 3. Artist portraits (4:5)
# ---------------------------------------------------------------------------
PORTRAIT = (720, 900)

save(
    mono(crop_ratio(hero, 0.8, 0.615, 0.5), contrast=1.04, brightness=1.0, grain=3.5, vignette=0.20, seed=21).resize(PORTRAIT, Image.Resampling.LANCZOS),
    "artist-elena-voss.jpg",
)

portrait_plan = [
    ("artist-kai-mercer.jpg", "photo-1506794778202-cad84cf45f1d", 0.5, 0.42, 1.14, 0.94, 0.28, 22),
    ("artist-paper-moons.jpg", "photo-1521337581100-8ca9a73a5f79", 0.5, 0.42, 1.16, 0.94, 0.30, 23),
    ("artist-sable.jpg", "photo-1531123897727-8f129e1688ce", 0.5, 0.34, 1.10, 0.94, 0.26, 24),
    ("artist-noa-laurent.jpg", "photo-1534528741775-53994a69daeb", 0.5, 0.36, 1.08, 0.93, 0.26, 25),
    ("artist-idris-hale.jpg", "photo-1521119989659-a83eee488004", 0.5, 0.34, 1.12, 0.95, 0.25, 26),
    ("artist-mara-lin.jpg", "photo-1544005313-94ddf0286df2", 0.5, 0.34, 1.10, 0.95, 0.25, 27),
    ("artist-juniper-vale.jpg", "photo-1524504388940-b1c1722653e1", 0.5, 0.34, 1.10, 0.93, 0.28, 28),
]

for name, pid, cx, cy, contrast, brightness, vignette, seed in portrait_plan:
    src = fetch(pid, 1400)
    graded = mono(crop_ratio(src, 0.8, cx, cy), contrast=contrast, brightness=brightness, grain=5, vignette=vignette, seed=seed)
    save(graded.resize(PORTRAIT, Image.Resampling.LANCZOS), name)

# ---------------------------------------------------------------------------
# 4. Video stills (16:9, 1600x900)
# ---------------------------------------------------------------------------
VIDEO = (1600, 900)

city_src = fetch("photo-1519501025264-65ba15a82390", 1600)
save(
    mono(crop_ratio(city_src, 16 / 9, 0.5, 0.42), contrast=1.14, brightness=0.97, grain=5, vignette=0.24, seed=31).resize(VIDEO, Image.Resampling.LANCZOS),
    "video-after-hours.jpg",
)

save(
    mono(crop_ratio(g_bloom, 16 / 9, 0.5, 0.08), contrast=1.04, brightness=1.0, grain=2.5, vignette=0.18, seed=32).resize(VIDEO, Image.Resampling.LANCZOS),
    "video-static-bloom.jpg",
)

save(
    mono(crop_ratio(g_tide, 16 / 9, 0.5, 0.32), contrast=1.04, brightness=1.0, grain=2.5, vignette=0.16, seed=33).resize(VIDEO, Image.Resampling.LANCZOS),
    "video-low-tide.jpg",
)

save(
    mono(crop_ratio(g_arch, 16 / 9, 0.5, 0.5, zoom=1.04), contrast=1.04, brightness=1.0, grain=2.5, vignette=0.18, seed=34).resize(VIDEO, Image.Resampling.LANCZOS),
    "video-concrete-hymn.jpg",
)

save(
    mono(crop_ratio(noa_src, 16 / 9, 0.5, 0.22, zoom=1.12), contrast=1.08, brightness=0.9, grain=6, vignette=0.34, blur=1.3, seed=35).resize(VIDEO, Image.Resampling.LANCZOS),
    "video-soft-focus.jpg",
)

# ---------------------------------------------------------------------------
# 5. Editorial images for inner pages
# ---------------------------------------------------------------------------
save(
    mono(crop_ratio(hero, 16 / 9, 0.6, 0.48), contrast=1.04, brightness=0.95, grain=3.5, vignette=0.24, seed=41).resize((1600, 900), Image.Resampling.LANCZOS),
    "editorial-hero-wide.jpg",
)

save(
    mono(crop_ratio(city_src, 16 / 9, 0.5, 0.5), contrast=1.16, brightness=0.9, grain=5, vignette=0.30, seed=42).resize(VIDEO, Image.Resampling.LANCZOS),
    "editorial-city.jpg",
)

print("Done.")
