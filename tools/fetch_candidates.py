"""Dev-only helper: fetch preview candidates from Unsplash for art direction review."""
import concurrent.futures
import io
import os
import sys

import requests
from PIL import Image, ImageDraw

OUT = os.path.join(os.environ.get("TEMP", "/tmp"), "sound-candidates")
os.makedirs(OUT, exist_ok=True)

IDS = sys.argv[1:]
session = requests.Session()


def fetch(pid):
    url = f"https://images.unsplash.com/{pid}?auto=format&fit=crop&w=480&q=65"
    try:
        r = session.get(url, timeout=25)
        if r.status_code != 200 or not r.content:
            return pid, None, r.status_code
        im = Image.open(io.BytesIO(r.content)).convert("RGB")
        return pid, im, r.status_code
    except Exception as exc:  # noqa: BLE001
        return pid, None, str(exc)


with concurrent.futures.ThreadPoolExecutor(max_workers=8) as pool:
    results = list(pool.map(fetch, IDS))

thumbs = []
for pid, im, status in results:
    print(pid, status)
    if im is not None:
        im.thumbnail((300, 300))
        thumbs.append((pid, im.copy()))

cols = 4
cell_w, cell_h = 310, 340
rows = (len(thumbs) + cols - 1) // cols
sheet = Image.new("RGB", (cols * cell_w, max(rows, 1) * cell_h), (15, 15, 15))
draw = ImageDraw.Draw(sheet)
for i, (pid, im) in enumerate(thumbs):
    x = (i % cols) * cell_w + 5
    y = (i // cols) * cell_h + 5
    sheet.paste(im, (x, y))
    draw.text((x + 2, y + 306), pid[-18:], fill=(230, 230, 230))

path = os.path.join(OUT, "contact-sheet.jpg")
sheet.save(path, quality=82)
print("SHEET", path)
