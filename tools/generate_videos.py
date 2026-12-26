"""Dev-only generator: short cinematic MP4 previews built from each video's
poster still and matching original audio preview. Run from the project root.
"""
from __future__ import annotations

import subprocess
from pathlib import Path

import imageio_ffmpeg

ROOT = Path(__file__).resolve().parent.parent
IMG = ROOT / "assets" / "img"
AUDIO = ROOT / "assets" / "media" / "audio"
OUT = ROOT / "assets" / "media" / "video"
OUT.mkdir(parents=True, exist_ok=True)
FFMPEG = imageio_ffmpeg.get_ffmpeg_exe()

PAIRS = [
    ("after-hours", "video-after-hours.jpg", "after-hours.mp3"),
    ("static-bloom", "video-static-bloom.jpg", "static-bloom.mp3"),
    ("soft-focus", "video-soft-focus.jpg", "soft-focus.mp3"),
    ("concrete-hymn", "video-concrete-hymn.jpg", "concrete-hymn.mp3"),
    ("low-tide", "video-low-tide.jpg", "low-tide.mp3"),
]

for slug, image, audio in PAIRS:
    output = OUT / f"{slug}.mp4"
    video_filter = (
        "[0:v]scale=1920:1080:force_original_aspect_ratio=increase,"
        "crop=1920:1080,"
        "zoompan=z='min(zoom+0.00045,1.13)':x='iw/2-(iw/zoom/2)':y='ih/2-(ih/zoom/2)':d=1:s=1280x720:fps=25,"
        "fade=t=in:st=0:d=0.5,fade=t=out:st=10.2:d=0.8,"
        "format=yuv420p[v]"
    )
    cmd = [
        FFMPEG, "-y", "-hide_banner", "-loglevel", "error",
        "-loop", "1", "-framerate", "25", "-i", str(IMG / image),
        "-i", str(AUDIO / audio),
        "-t", "11",
        "-filter_complex", video_filter,
        "-map", "[v]", "-map", "1:a",
        "-af", "afade=t=in:st=0:d=0.4,afade=t=out:st=9.8:d=1.2",
        "-c:v", "libx264", "-preset", "veryfast", "-crf", "26", "-pix_fmt", "yuv420p",
        "-c:a", "aac", "-b:a", "96k",
        "-shortest", "-movflags", "+faststart",
        str(output),
    ]
    subprocess.run(cmd, check=True)
    print(f"{output.name:24s} {output.stat().st_size / 1024:7.0f} KB")

print("Done.")
