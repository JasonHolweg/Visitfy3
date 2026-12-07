#!/usr/bin/env python3
"""
Visitfy3 – tools/v4-images.py
Erzeugt die optimierten Bilder für das Design 2026 („v4“) in assets/img/v4/:
AVIF (klein) und WebP (Rückfall) in mehreren Breiten plus Mini-Vorschau (LQIP) in lqip.json.
Die Seiten nutzen sie über vf_pic() aus partials/ui.php; fehlt ein Bild, zeigen sie das Original.

  python3 tools/v4-images.py tour    <quelle.jpg> <matterport-id>   → tour-<id>-{640,1024,1440,2000}  (16:9)
  python3 tools/v4-images.py partner <quelle.jpg> <slug> [thumb.jpg] → partner/<slug>-{480,800} (4:5) + -thumb.webp
  python3 tools/v4-images.py team    <quelle.png> [--box x,y,b,h]   → kristian-portrait-{320,560} (4:5, kleines Porträt)

Braucht Pillow ≥ 11.3 mit AVIF (pip install --upgrade pillow). Quellen möglichst groß, Zuschnitt mittig.
Neues Teamfoto: danach in partials/ui.php (vf_team_pic) die Dateigröße des Originals eintragen.
"""
import base64, io, json, sys
from pathlib import Path
from PIL import Image, ImageOps, features

ROOT = Path(__file__).resolve().parent.parent
OUT = ROOT / 'assets' / 'img' / 'v4'
JOBS = {
    'tour': {'ratio': (16, 9), 'widths': [640, 1024, 1440, 2000], 'name': 'tour-{key}', 'focus': 0.5},
    'partner': {'ratio': (4, 5), 'widths': [480, 800], 'name': 'partner/{key}', 'focus': 0.35},
    'team': {'ratio': (4, 5), 'widths': [320, 560], 'name': 'kristian-portrait', 'focus': 0.3},
}


def crop(im, ratio, focus_y):
    """Auf Seitenverhältnis zuschneiden; waagerecht mittig, senkrecht bei focus_y (0 oben, 1 unten)."""
    w, h = im.size
    rw, rh = ratio
    if w * rh > h * rw:  # zu breit
        nw = round(h * rw / rh)
        x = (w - nw) // 2
        return im.crop((x, 0, x + nw, h))
    nh = round(w * rh / rw)
    y = round((h - nh) * focus_y)
    return im.crop((0, y, w, y + nh))


def save_pair(im, base: Path):
    base.parent.mkdir(parents=True, exist_ok=True)
    im.save(base.with_suffix('.avif'), 'AVIF', quality=52, speed=4)
    im.save(base.with_suffix('.webp'), 'WEBP', quality=78, method=6)


def lqip(im) -> str:
    small = im.copy()
    small.thumbnail((24, 24 * im.height // im.width + 1))
    buf = io.BytesIO()
    small.save(buf, 'WEBP', quality=40)
    return 'data:image/webp;base64,' + base64.b64encode(buf.getvalue()).decode()


def main():
    if len(sys.argv) < 3 or sys.argv[1] not in JOBS:
        print(__doc__)
        sys.exit(1)
    if not features.check('avif'):
        sys.exit('Pillow ohne AVIF – bitte „pip install --upgrade pillow“.')
    argv = sys.argv[1:]
    box = None
    if '--box' in argv:
        i = argv.index('--box')
        box = [int(v) for v in argv[i + 1].split(',')]
        del argv[i:i + 2]
    sys.argv = [sys.argv[0]] + argv
    kind, src = sys.argv[1], Path(sys.argv[2])
    job = JOBS[kind]
    key = sys.argv[3] if len(sys.argv) > 3 and not sys.argv[3].startswith('--') else ''
    if kind != 'team' and not key:
        sys.exit('Name fehlt (Matterport-ID bzw. Slug).')
    name = job['name'].format(key=key)

    im = ImageOps.exif_transpose(Image.open(src)).convert('RGB')
    if box:  # eigener Ausschnitt x,y,Breite,Höhe (z. B. Kopf und Schultern)
        im = im.crop((box[0], box[1], box[0] + box[2], box[1] + box[3]))
    im = crop(im, job['ratio'], job['focus'])
    made = []
    for w in job['widths']:
        if w > im.width:
            print(f'  Hinweis: Quelle nur {im.width} px breit – {w} wird hochskaliert.')
        h = round(w * job['ratio'][1] / job['ratio'][0])
        save_pair(im.resize((w, h), Image.LANCZOS), OUT / f'{name}-{w}')
        made.append(f'{name}-{w}')

    if kind == 'partner':
        t = ImageOps.exif_transpose(Image.open(sys.argv[4])).convert('RGB') if len(sys.argv) > 4 else crop(im, (1, 1), 0.2)
        t = crop(t, (1, 1), 0.5).resize((120, 120), Image.LANCZOS)
        t.save(OUT / f'{name}-thumb.webp', 'WEBP', quality=80, method=6)
        made.append(f'{name}-thumb')

    lq_file = OUT / 'lqip.json'
    data = json.loads(lq_file.read_text()) if lq_file.exists() else {}
    data[name] = lqip(im)
    lq_file.write_text(json.dumps(data, ensure_ascii=False, indent=1) + '\n')
    print('✓', ', '.join(made), '+ LQIP')


if __name__ == '__main__':
    main()
