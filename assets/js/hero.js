/* Visitfy3 – assets/js/hero.js · wird inline in index.php ausgegeben (direkt nach Hero und Geräte-Bühne). */
{
  /* Hero: eine Kugel aus quadratischen Punkten (wie die Punktekarte), die sich langsam dreht –
     der 360°-Blick als Zeichnung, schwarz/weiß, ohne Foto. Eine Leinwand, pro Bild nur fillRect:
     läuft auch auf dem Handy flüssig. Mit Maus folgt die Kugel dem Zeiger, die Gradzahl zählt mit.
     Pausiert, sobald der Hero nicht mehr zu sehen ist. Ohne Bewegung (reduced motion): ein Standbild. */
  const hero = document.getElementById('start');
  const cv = hero && hero.querySelector('.hero__orb canvas');
  const ctx = cv && cv.getContext('2d');
  if (ctx) {
    const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const mouse = matchMedia('(hover: hover) and (pointer: fine)').matches;
    const deg = hero.querySelector('.hero__deg b');
    const small = Math.min(innerWidth, innerHeight) < 700;
    const RAD = Math.PI / 180;

    /* Punkte auf Breiten- und Längenkreisen */
    const stepLat = small ? 7.5 : 6, perEq = small ? 56 : 76;
    const pts = [];
    for (let lat = -84; lat <= 84.01; lat += stepLat) {
      const c = Math.cos(lat * RAD), y = Math.sin(lat * RAD);
      const n = Math.max(6, Math.round(perEq * c));
      const eq = Math.abs(lat) < 0.01 ? 1.55 : 1;
      for (let i = 0; i < n; i++) {
        const lon = (i / n) * Math.PI * 2;
        pts.push(c * Math.sin(lon), y, c * Math.cos(lon), eq);
      }
    }

    const TILT_X = -0.44, TILT_Z = 0.3, SPEED = (Math.PI * 2) / 52;
    let size = 0, dpr = 1, yaw = 0.6, ox = 0, oy = 0, tx = 0, ty = 0, grow = still ? 1 : 0;
    let raf = 0, prev = 0, seen = true, shown = -1;

    const fit = () => {
      const css = cv.clientWidth;
      dpr = Math.min(2, devicePixelRatio || 1);
      const px = Math.round(css * dpr);
      if (px && px !== size) { size = px; cv.width = px; cv.height = px; }
    };

    const draw = () => {
      if (!size) return;
      const a = yaw + ox, p = TILT_X + oy;
      const ca = Math.cos(a), sa = Math.sin(a), cp = Math.cos(p), sp = Math.sin(p), cz = Math.cos(TILT_Z), sz = Math.sin(TILT_Z);
      const R = size * 0.4, mid = size / 2, unit = Math.max(dpr, size * 0.0062) * (0.35 + 0.65 * grow);
      ctx.clearRect(0, 0, size, size);
      ctx.fillStyle = '#fff';
      for (let i = 0; i < pts.length; i += 4) {
        const x0 = pts[i], y0 = pts[i + 1], z0 = pts[i + 2];
        const x1 = x0 * ca + z0 * sa, z1 = z0 * ca - x0 * sa;          /* Drehung um die eigene Achse */
        const y2 = y0 * cp - z1 * sp, z2 = y0 * sp + z1 * cp;          /* nach vorn geneigt */
        const x3 = x1 * cz - y2 * sz, y3 = x1 * sz + y2 * cz;          /* leicht gekippt */
        const t = (z2 + 1) / 2, k = 1 / (1 - z2 * 0.24);
        const s = unit * (0.42 + 0.58 * t) * k * pts[i + 3];
        ctx.globalAlpha = (0.09 + 0.91 * t * t) * grow;
        ctx.fillRect(mid + x3 * R * k - s / 2, mid - y3 * R * k - s / 2, s, s);
      }
      ctx.globalAlpha = 1;
      if (deg) {
        const d = ((Math.round(a / RAD) % 360) + 360) % 360;
        if (d !== shown) { shown = d; deg.textContent = d; }
      }
    };

    const loop = (now) => {
      const dt = Math.min(0.05, (now - prev) / 1000);
      prev = now;
      yaw += SPEED * dt;
      const k = 1 - Math.exp(-dt * 3.2);
      ox += (tx - ox) * k;
      oy += (ty - oy) * k;
      if (grow < 1) grow = Math.min(1, grow + dt / 1.3);
      draw();
      raf = seen ? requestAnimationFrame(loop) : 0;
    };
    const start = () => { if (!raf && seen && !still) { prev = performance.now(); raf = requestAnimationFrame(loop); } };

    fit();
    draw();
    let rT = 0;
    addEventListener('resize', () => { clearTimeout(rT); rT = setTimeout(() => { fit(); draw(); }, 120); });
    if (!still) {
      if (mouse) {
        addEventListener('pointermove', (e) => {
          if (e.pointerType !== 'mouse') return;
          tx = ((e.clientX / innerWidth) * 2 - 1) * 0.7;
          ty = ((e.clientY / innerHeight) * 2 - 1) * 0.26;
        }, { passive: true });
      }
      if ('IntersectionObserver' in window) {
        new IntersectionObserver((list) => { seen = list[list.length - 1].isIntersecting; start(); }).observe(hero);
      }
      start();
    }
  }

  /* Geräte-Bühne: Laptop, Handy und Tablet kommen einmal herein, sobald sie zu sehen sind (nur transform/opacity). */
  const scene = document.querySelector('.showcase .hero__scene');
  if (scene) {
    if ('IntersectionObserver' in window) {
      const io = new IntersectionObserver((list) => {
        if (list.some((en) => en.isIntersecting)) { scene.classList.add('is-in'); io.disconnect(); }
      }, { threshold: 0.28 });
      io.observe(scene);
    } else {
      scene.classList.add('is-in');
    }
  }
}
