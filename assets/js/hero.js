/* Visitfy3 – assets/js/hero.js · wird inline in index.php ausgegeben (vor dem ersten Bild). */
{
  /* Hero: Der Rundgang füllt erst den Bildschirm und wird beim Scrollen zum Display des Laptops.
     Läuft direkt nach dem Hero-Markup, damit vor dem ersten Bild schon der Startzustand steht. */
  const hero = document.getElementById('start');
  const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (hero && !still) {
    hero.classList.add('hero--scroll');
    const stage = hero.querySelector('.hero__stage');
    const lap = hero.querySelector('.hero__laptop');
    const lapDev = lap.querySelector('.device');
    const scr = lap.querySelector('.device__screen');
    const phone = hero.querySelector('.hero__phone');
    const tab = hero.querySelector('.hero__tablet');
    const copy = hero.querySelector('.hero__copy');
    const shade = hero.querySelector('.hero__shade');
    const tag = hero.querySelector('.hero__tag');
    const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
    const ease = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
    let vw = 0, vh = 0, s0 = 1, dx = 0, dy = 0, wx = 0, wy = 0, last = -1;

    const measure = () => {
      vw = stage.clientWidth;
      vh = stage.clientHeight;
      const w = lap.offsetWidth, h = lap.offsetHeight;
      let x = 0, y = 0, el = scr;
      while (el && el !== lap) { x += el.offsetLeft; y += el.offsetTop; el = el.offsetParent; }
      const sw = scr.offsetWidth, sh = scr.offsetHeight;
      dx = x + sw / 2 - w / 2;
      dy = y + sh / 2 - h / 2;
      s0 = Math.max(vw / sw, vh / sh) * 1.02;
      wx = lap.offsetLeft;
      wy = lap.offsetTop;
      last = -1;
    };

    const progress = () => {
      const r = hero.getBoundingClientRect();
      return clamp(-r.top / Math.max(1, hero.offsetHeight - vh));
    };

    const render = (p) => {
      if (Math.abs(p - last) < 0.0004) return;
      last = p;
      const e = ease(clamp((p - 0.03) / 0.5));
      const s = Math.pow(s0, 1 - e);
      const cx = vw / 2 + (wx + dx - vw / 2) * e;
      const cy = vh / 2 + (wy + dy - vh / 2) * e;
      lap.style.transform = `translate(${(cx - wx - s * dx).toFixed(2)}px,${(cy - wy - s * dy).toFixed(2)}px) scale(${s.toFixed(4)})`;
      lapDev.style.setProperty('--glare', (e * 0.85).toFixed(3));
      const c = clamp(1 - p / 0.1);
      copy.style.opacity = c;
      copy.style.transform = `translateY(${((1 - c) * -4).toFixed(2)}vh)`;
      copy.style.visibility = c < 0.02 ? 'hidden' : '';
      shade.style.opacity = c;
      const e2 = ease(clamp((p - 0.42) / 0.3));
      const e3 = ease(clamp((p - 0.5) / 0.3));
      phone.style.opacity = e2;
      phone.style.transform = `translate(${((1 - e2) * -6).toFixed(2)}vw,${((1 - e2) * 60).toFixed(2)}vh)`;
      tab.style.opacity = e3;
      tab.style.transform = `translate(${((1 - e3) * 6).toFixed(2)}vw,${((1 - e3) * 60).toFixed(2)}vh)`;
      const e4 = ease(clamp((p - 0.74) / 0.16));
      tag.style.opacity = e4;
      tag.style.transform = `translateY(${((1 - e4) * 3).toFixed(2)}vh)`;
    };

    hero.heroCtl = { measure, render, progress };
    measure();
    render(progress());
  }
}
