#!/usr/bin/env python3
"""
Visitfy3 – tools/og/make.py
Vorschaubilder beim Teilen (Open Graph, 1200 × 630) und Favicons erzeugen.
Braucht einen lokalen PHP-Server auf dem Repo (oder einer Kopie mit echten Daten), z. B.
  php -S 127.0.0.1:8080 -t . &   →   python3 tools/og/make.py http://127.0.0.1:8080
und Playwright mit Chromium (pip install playwright && playwright install chromium).
Ergebnis: assets/img/og/<seite>.jpg, favicon.ico, assets/img/icons/*.png
"""
import io, sys
from pathlib import Path
from PIL import Image
from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parents[2]
BASE = (sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8080').rstrip('/')
PAGES = ['home', 'partner', 'kontakt', 'faq', 'ueber-uns']
EXE = '/usr/bin/google-chrome' if Path('/usr/bin/google-chrome').exists() else None

(ROOT / 'assets/img/og').mkdir(parents=True, exist_ok=True)
(ROOT / 'assets/img/icons').mkdir(parents=True, exist_ok=True)
with sync_playwright() as p:
    b = p.chromium.launch(executable_path=EXE) if EXE else p.chromium.launch()
    pg = b.new_page(viewport={'width': 1200, 'height': 630}, device_scale_factor=2)
    for name in PAGES:
        pg.goto(f'{BASE}/tools/og/og.php?p={name}', wait_until='networkidle')
        pg.evaluate('document.fonts.ready')
        pg.wait_for_timeout(400)
        im = Image.open(io.BytesIO(pg.screenshot(type='png'))).convert('RGB').resize((1200, 630), Image.LANCZOS)
        out = ROOT / 'assets/img/og' / f'{name}.jpg'
        im.save(out, 'JPEG', quality=86, optimize=True, progressive=True)
        print('✓', out.relative_to(ROOT), f'{out.stat().st_size // 1024} KB')
    # Favicons aus assets/img/icons/favicon.svg (weißes Zeichen auf Schwarz)
    svg = (ROOT / 'assets/img/icons/favicon.svg').read_text()
    pg = b.new_page(viewport={'width': 512, 'height': 512}, device_scale_factor=1)
    pg.set_content(f'<html><body style="margin:0;background:#000">{svg.replace("<svg ", "<svg width=\"512\" height=\"512\" ", 1)}</body></html>')
    big = Image.open(io.BytesIO(pg.screenshot(type='png', clip={'x': 0, 'y': 0, 'width': 512, 'height': 512}))).convert('RGB')
    for size, name in [(180, 'apple-touch-icon.png'), (192, 'icon-192.png'), (512, 'icon-512.png'), (48, 'icon-48.png')]:
        big.resize((size, size), Image.LANCZOS).save(ROOT / 'assets/img/icons' / name, optimize=True)
    big.save(ROOT / 'favicon.ico', sizes=[(16, 16), (32, 32), (48, 48)])
    print('✓ favicon.ico, assets/img/icons/*.png')
    b.close()
