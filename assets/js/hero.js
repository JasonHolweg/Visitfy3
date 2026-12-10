/* Visitfy3 – assets/js/hero.js · wird inline ausgegeben: index.php (nach Hero und Geräte-Bühne), pages/about.php (nach dem Hero). */
{
  /* Drehende Form aus quadratischen Punkten (wie die Punktekarte) – der 360°-Blick als Zeichnung, schwarz/weiß, ohne Foto.
     Markup: <div data-orb="sphere|cube"><canvas></canvas></div>, Gradzahl optional in [data-orb-deg] derselben Section.
     Startseite: Kugel. Über uns: Würfel (ein Raum). Eine Leinwand, pro Bild nur fillRect: läuft auch auf dem Handy flüssig.
     Mit Maus folgt die Form dem Zeiger. Pausiert außerhalb des Bildschirms. Ohne Bewegung (reduced motion): ein Standbild. */
  const RAD = Math.PI / 180;
  const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const mouse = matchMedia('(hover: hover) and (pointer: fine)').matches;
  const small = Math.min(innerWidth, innerHeight) < 700;

  /* Formen: je Punkt x, y, z, Größe. Kugel = Breiten- und Längenkreise; Würfel = ein Raum aus Kanten und Wandrastern. */
  const shapes = {
    sphere() {
      const pts = [], stepLat = small ? 7.5 : 6, perEq = small ? 56 : 76;
      for (let lat = -84; lat <= 84.01; lat += stepLat) {
        const c = Math.cos(lat * RAD), y = Math.sin(lat * RAD);
        const n = Math.max(6, Math.round(perEq * c));
        const eq = Math.abs(lat) < 0.01 ? 1.55 : 1;
        for (let i = 0; i < n; i++) {
          const lon = (i / n) * Math.PI * 2;
          pts.push(c * Math.sin(lon), y, c * Math.cos(lon), eq);
        }
      }
      return { pts, tiltX: -0.44, tiltZ: 0.3, depth: 1, dim: 0.09 };
    },
    cube() {
      const pts = [], h = 0.56, n = small ? 12 : 16, g = small ? 6 : 8;
      const axes = [[0, 1, 2], [1, 2, 0], [2, 0, 1]];
      for (const [a, b, c] of axes) {
        for (const sb of [-1, 1]) for (const sc of [-1, 1]) {
          /* Kante entlang Achse a (Ecken nur einmal: bei der ersten Achse) */
          for (let i = (a === 0 ? 0 : 1); i <= (a === 0 ? n : n - 1); i++) {
            const v = [0, 0, 0];
            v[a] = (i / n * 2 - 1) * h; v[b] = sb * h; v[c] = sc * h;
            pts.push(v[0], v[1], v[2], 1.5);
          }
        }
        /* Wandraster auf den beiden Flächen senkrecht zu Achse a */
        for (const sa of [-1, 1]) for (let i = 1; i < g; i++) for (let j = 1; j < g; j++) {
          const v = [0, 0, 0];
          v[a] = sa * h; v[b] = (i / g * 2 - 1) * h; v[c] = (j / g * 2 - 1) * h;
          pts.push(v[0], v[1], v[2], 0.62);
        }
      }
      return { pts, tiltX: -0.5, tiltZ: 0.1, depth: h * 1.74, dim: 0.26 };
    },
  };

  document.querySelectorAll('[data-orb]').forEach((box) => {
    const cv = box.querySelector('canvas');
    const ctx = cv && cv.getContext('2d');
    if (!ctx) return;
    const host = box.closest('section') || box;
    const deg = host.querySelector('[data-orb-deg]');
    const { pts, tiltX: TILT_X, tiltZ: TILT_Z, depth: DEPTH, dim: DIM } = (shapes[box.dataset.orb] || shapes.sphere)();
    const SPEED = (Math.PI * 2) / 52;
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
        const t = Math.min(1, Math.max(0, (z2 / DEPTH + 1) / 2)), k = 1 / (1 - z2 * 0.24);
        const s = unit * (0.42 + 0.58 * t) * k * pts[i + 3];
        ctx.globalAlpha = (DIM + (1 - DIM) * t * t) * grow;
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
        new IntersectionObserver((list) => { seen = list[list.length - 1].isIntersecting; start(); }).observe(box);
      }
      start();
    }
  });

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
