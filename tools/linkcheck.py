"""Dev-only link check. Crawls internal links on all main pages and reports non-200 targets."""
from __future__ import annotations

import html
import re
import sys
from urllib.parse import urljoin, urlparse

import requests

BASE = sys.argv[1] if len(sys.argv) > 1 else "http://127.0.0.1:8000/"
HOME = urljoin(BASE, "index.php")
SESSION = requests.Session()

SEEDS = [
    "index.php", "music.php", "videos.php", "artists.php", "albums.php",
    "artist.php?slug=elena-voss", "album.php?slug=after-hours", "song.php?id=1",
    "video.php?slug=after-hours", "browse.php?type=genres", "browse.php?type=languages",
    "browse.php?type=years", "search.php", "search.php?q=elena", "login.php",
    "register.php", "about.php", "contact.php", "privacy.php", "terms.php",
]

seen_pages: set[str] = set()
to_visit = [urljoin(HOME, p) for p in SEEDS]
checked: dict[str, tuple[int, str]] = {}
problems: list[str] = []


def check(url: str) -> tuple[int, str]:
    if url in checked:
        return checked[url]
    try:
        r = SESSION.get(url, timeout=20, allow_redirects=True)
        result = (r.status_code, r.headers.get("Content-Type", ""))
    except Exception as exc:  # noqa: BLE001
        result = (0, str(exc))
    checked[url] = result
    return result


while to_visit:
    page_url = to_visit.pop(0)
    if page_url in seen_pages:
        continue
    seen_pages.add(page_url)
    status, ctype = check(page_url)
    if status != 200:
        problems.append(f"PAGE {status} {page_url}")
        continue
    if "text/html" not in ctype:
        continue
    r = SESSION.get(page_url, timeout=20)
    refs = re.findall(r'(?:href|src)="([^"]+)"', r.text)
    for raw in refs:
        ref = html.unescape(raw).strip()
        if not ref or ref.startswith("#") or ref.startswith("mailto:") or ref.startswith("tel:") or ref.startswith("javascript:"):
            continue
        target = urljoin(page_url, ref)
        if urlparse(target).netloc != urlparse(HOME).netloc:
            continue
        status, _ = check(target)
        if status != 200:
            problems.append(f"LINK {status} {target} (found on {page_url})")
        elif target not in seen_pages and target.endswith(".php") and "api/" not in target and "404.php" not in target:
            to_visit.append(target)

print(f"Pages crawled: {len(seen_pages)} | URLs checked: {len(checked)} | Problems: {len(problems)}")
for p in problems[:30]:
    print(" -", p)
sys.exit(1 if problems else 0)
