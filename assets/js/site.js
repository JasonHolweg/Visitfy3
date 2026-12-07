/* Visitfy3 – assets/js/site.js · Design 2026 („v4“). Ohne Bibliotheken.
   Kern (Menü, Einblenden, Geräte, Formulare), Startseite (Ergebnisse, Rundgänge, Foto/Rundgang),
   Partnerseite (Zahlen, Rechner, Dashboard, Empfehlung, Stimmen). Der Hero-Ablauf steht inline in index.php. */
{
  const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const preview = document.documentElement.hasAttribute('data-preview');
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
  const ease = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
  const heroCtl = document.getElementById('start')?.heroCtl || null;

  /* Menü auf dem Handy */
  const menuBtn = $('.nav__menu');
  const menu = $('#menu');
  const setMenu = (open) => {
    menuBtn.setAttribute('aria-expanded', String(open));
    menu.classList.toggle('is-open', open);
    document.body.style.overflow = open ? 'hidden' : '';
  };
  menuBtn.addEventListener('click', () => setMenu(menuBtn.getAttribute('aria-expanded') !== 'true'));
  menu.addEventListener('click', (e) => { if (e.target.closest('a')) setMenu(false); });
  addEventListener('keydown', (e) => { if (e.key === 'Escape' && menu.classList.contains('is-open')) { setMenu(false); menuBtn.focus(); } });

  /* Sanftes Einblenden */
  const ups = $$('.up');
  if (still || !('IntersectionObserver' in window)) {
    ups.forEach((el) => el.classList.add('is-in'));
  } else {
    const upIO = new IntersectionObserver((list) => list.forEach((en) => {
      if (en.isIntersecting) { en.target.classList.add('is-in'); upIO.unobserve(en.target); }
    }), { rootMargin: '0px 0px -8% 0px' });
    ups.forEach((el) => upIO.observe(el));
  }

  /* Ergebnisse zählen hoch */
  const nums = $$('[data-to]');
  if (!still && 'IntersectionObserver' in window) {
    nums.forEach((el) => { el.textContent = (el.dataset.pre || '') + '0'; });
    const numIO = new IntersectionObserver((list) => list.forEach((en) => {
      if (!en.isIntersecting) return;
      numIO.unobserve(en.target);
      const el = en.target, to = Number(el.dataset.to), pre = el.dataset.pre || '', t0 = performance.now();
      const step = (now) => {
        const k = clamp((now - t0) / 1500);
        el.textContent = pre + Math.round(to * (1 - Math.pow(1 - k, 3)));
        if (k < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
    }), { threshold: 0.6 });
    nums.forEach((el) => numIO.observe(el));
  }

  /* Rundgänge: Auswahl, Autoplay, echter Rundgang per Klick */
  const tours = $('.tours');
  let pickTour = () => {};
  if (tours) {
    const tabs = $$('[role="tab"]', tours);
    const panels = $$('.tour', tours);
    const closeBtn = $('.tours__close', tours);
    let idx = 0, auto = !still, seen = false, timer = 0;
    const arm = () => {
      clearTimeout(timer);
      tours.classList.toggle('is-auto', auto && seen);
      const bar = $('[aria-selected="true"] i', tours);
      if (bar) { bar.style.animation = 'none'; void bar.offsetWidth; bar.style.animation = ''; }
      if (auto && seen) timer = setTimeout(() => set(idx + 1), 7000);
    };
    const set = (n, byUser) => {
      idx = (n + tabs.length) % tabs.length;
      tabs.forEach((t, k) => { const on = k === idx; t.setAttribute('aria-selected', String(on)); t.tabIndex = on ? 0 : -1; });
      panels.forEach((p, k) => p.classList.toggle('is-active', k === idx));
      if (byUser) auto = false;
      arm();
    };
    pickTour = (id) => { const k = panels.findIndex((p) => p.dataset.tour === id); if (k > -1) set(k, true); };
    tabs.forEach((t, k) => {
      t.addEventListener('click', () => set(k, true));
      t.addEventListener('keydown', (e) => {
        const map = { ArrowRight: idx + 1, ArrowLeft: idx - 1, Home: 0, End: tabs.length - 1 };
        if (e.key in map) { e.preventDefault(); set(map[e.key], true); tabs[idx].focus(); }
      });
    });
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(([en]) => { seen = en.isIntersecting; arm(); }, { threshold: 0.5 }).observe(tours);
    }
    tours.addEventListener('click', (e) => {
      const a = e.target.closest('[data-embed]');
      if (!a || preview) return; /* Vorschau: der Link öffnet den Rundgang in einem neuen Tab */
      e.preventDefault();
      const frame = document.createElement('iframe');
      frame.className = 'tour__frame';
      frame.src = a.dataset.embed;
      frame.title = a.dataset.title || '360°-Rundgang';
      frame.allow = 'fullscreen; xr-spatial-tracking';
      frame.setAttribute('allowfullscreen', '');
      a.closest('.tour').append(frame);
      tours.classList.add('is-live');
      auto = false;
      arm();
      closeBtn.hidden = false;
      closeBtn.focus();
    });
    closeBtn.addEventListener('click', () => {
      $$('.tour__frame', tours).forEach((f) => f.remove());
      tours.classList.remove('is-live');
      closeBtn.hidden = true;
      $('.tour.is-active [data-embed]', tours)?.focus();
    });
  }
  $$('[data-go]').forEach((a) => a.addEventListener('click', () => pickTour(a.dataset.go)));

  /* Foto oder Rundgang: der Ausschnitt öffnet sich zum ganzen Raum */
  const rev = $('.reveal');
  let revCtl = null;
  if (rev && !still) {
    rev.classList.add('reveal--scroll');
    const stage = $('.reveal__stage', rev), clip = $('.reveal__clip', rev), img = $('.reveal__img', rev);
    const frame = $('.reveal__frame', rev), capA = $('.reveal__a', rev), capB = $('.reveal__b', rev), shade = $('.reveal__shade', rev);
    let last = -1;
    revCtl = () => {
      const r = rev.getBoundingClientRect();
      const vh = stage.clientHeight, vw = stage.clientWidth;
      if (r.bottom < -vh || r.top > vh * 2) return;
      const p = clamp(-r.top / Math.max(1, rev.offsetHeight - vh));
      if (Math.abs(p - last) < 0.0004) return;
      last = p;
      const e = ease(clamp((p - 0.12) / 0.58));
      const small = vw < 760;
      const w0 = small ? 0.66 : 0.3, h0 = small ? 0.38 : 0.46;
      const ix = ((1 - w0) / 2) * (1 - e) * 100, iy = ((1 - h0) / 2) * (1 - e) * 100;
      clip.style.clipPath = `inset(${iy.toFixed(3)}% ${ix.toFixed(3)}% ${iy.toFixed(3)}% ${ix.toFixed(3)}%)`;
      img.style.transform = `scale(${(1.14 - 0.14 * e).toFixed(4)})`;
      frame.style.cssText = `top:${iy}%;bottom:${iy}%;left:${ix}%;right:${ix}%;opacity:${clamp(1 - e / 0.3)}`;
      capA.style.opacity = clamp(1 - (p - 0.1) / 0.14);
      const eb = ease(clamp((p - 0.7) / 0.14));
      capB.style.opacity = eb;
      shade.style.opacity = eb;
      capB.style.transform = `translateY(${((1 - eb) * 3).toFixed(2)}vh)`;
    };
  }

  const wraps = $$('[data-tilt]');
  const widths = new Map();
  const measureDevs = () => wraps.forEach((w) => widths.set(w, w.offsetWidth));

  /* Scrollen und Größe */
  let ticking = false;
  const frameUpdate = () => {
    ticking = false;
    if (heroCtl) heroCtl.render(heroCtl.progress());
    if (revCtl) revCtl();
  };
  const onScroll = () => { if (!ticking) { ticking = true; requestAnimationFrame(frameUpdate); } };
  addEventListener('scroll', onScroll, { passive: true });
  let rT = 0;
  addEventListener('resize', () => {
    clearTimeout(rT);
    rT = setTimeout(() => { if (heroCtl) heroCtl.measure(); measureDevs(); onScroll(); }, 120);
  });
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(() => { if (heroCtl) heroCtl.measure(); onScroll(); });
  frameUpdate();

  /* Geräte: leichtes Schweben und Neigung zum Mauszeiger */
  if (!still && wraps.length && 'IntersectionObserver' in window) {
    measureDevs();
    const T = { x: 0, y: 0, tx: 0, ty: 0 };
    addEventListener('pointermove', (e) => {
      if (e.pointerType !== 'mouse') return;
      T.tx = (e.clientX / innerWidth) * 2 - 1;
      T.ty = (e.clientY / innerHeight) * 2 - 1;
    }, { passive: true });
    const live = new Set();
    let raf = 0, prev = performance.now();
    const loop = (now) => {
      const dt = Math.min(0.05, (now - prev) / 1000);
      prev = now;
      const k = 1 - Math.exp(-dt * 3);
      T.x += (T.tx - T.x) * k;
      T.y += (T.ty - T.y) * k;
      const t = now / 1000;
      const heroK = heroCtl ? ease(clamp((heroCtl.progress() - 0.7) / 0.2)) : 1;
      let i = 0;
      live.forEach((w) => {
        const d = w.firstElementChild;
        const m = w.closest('.hero') ? heroK : 1;
        i += 1;
        d.style.setProperty('--ty', (T.x * 4 * m).toFixed(3));
        d.style.setProperty('--tx', (-T.y * 3 * m).toFixed(3));
        d.style.setProperty('--fy', (Math.sin(t * 0.8 + i * 1.7) * (widths.get(w) || 0) * 0.008 * m).toFixed(2) + 'px');
        d.style.setProperty('--gx', (T.x * 6).toFixed(2) + '%');
        d.style.setProperty('--gy', (-T.y * 3).toFixed(2) + '%');
      });
      raf = live.size ? requestAnimationFrame(loop) : 0;
    };
    const devIO = new IntersectionObserver((list) => {
      list.forEach((en) => (en.isIntersecting ? live.add(en.target) : live.delete(en.target)));
      if (live.size && !raf) { prev = performance.now(); raf = requestAnimationFrame(loop); }
    });
    wraps.forEach((w) => devIO.observe(w));
  }

  /* Formulare: Pflichtfelder prüfen, dann ohne Seitenwechsel senden (Handler antworten mit JSON) */
  $$('form.form').forEach((form) => {
    const msg = $('.form__msg', form);
    const say = (text, ok) => {
      msg.hidden = false;
      msg.textContent = text;
      msg.classList.toggle('is-ok', !!ok);
      msg.classList.toggle('is-err', !ok);
    };
    form.addEventListener('submit', async (e) => {
      const bad = $$('[required]', form).find((f) => (f.type === 'checkbox' ? !f.checked : !f.value.trim()) || (f.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(f.value.trim())));
      if (bad) {
        e.preventDefault();
        const label = bad.type === 'checkbox' ? 'die Datenschutzhinweise bestätigen' : (bad.closest('.field')?.querySelector('span')?.firstChild?.textContent.trim() || 'alle Pflichtfelder') + ' angeben';
        say(bad.type === 'email' && bad.value.trim() ? 'Bitte eine gültige E-Mail-Adresse angeben.' : `Bitte ${label}.`, false);
        bad.focus();
        return;
      }
      if (preview) { e.preventDefault(); say('Vorschau: Hier wird nichts gesendet.', true); return; }
      if (!form.hasAttribute('data-ajax') || !window.fetch) return; /* ohne JS: normaler Versand */
      e.preventDefault();
      form.setAttribute('aria-busy', 'true');
      try {
        const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
        const data = await res.json();
        if (data.ok) {
          form.reset();
          say(form.dataset.ok || 'Danke! Wir melden uns persönlich.', true);
        } else {
          say(data.error || 'Das hat nicht geklappt. Bitte versuchen Sie es noch einmal.', false);
        }
      } catch (err) {
        say('Keine Verbindung. Bitte versuchen Sie es noch einmal oder schreiben Sie an info@visitfy.de.', false);
      }
      form.removeAttribute('aria-busy');
    });
  });

  /* Cookie-Hinweis (wie bisher: Einwilligung als Cookie, ein Jahr) */
  const cookie = $('#cookie');
  if (cookie && !/(?:^|; )visitfy_consent=/.test(document.cookie)) {
    setTimeout(() => { cookie.hidden = false; }, 900);
    cookie.addEventListener('click', (e) => {
      const b = e.target.closest('[data-consent]');
      if (!b) return;
      document.cookie = 'visitfy_consent=' + b.dataset.consent + '; max-age=31536000; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
      cookie.hidden = true;
    });
  }
}

{
  const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const fmt = (n) => Math.round(n).toLocaleString('de-DE');
  const easeOut = (t) => 1 - Math.pow(1 - t, 3);
  const hasIO = 'IntersectionObserver' in window;

  const tween = (el, from, to, ms) => {
    if (!el) return;
    if (still || from === to) { el.textContent = fmt(to); return; }
    cancelAnimationFrame(el.tw || 0);
    const t0 = performance.now();
    const step = (now) => {
      const k = Math.min(1, (now - t0) / ms);
      el.textContent = fmt(from + (to - from) * easeOut(k));
      if (k < 1) el.tw = requestAnimationFrame(step);
    };
    el.tw = requestAnimationFrame(step);
  };
  const onSeen = (el, cb, threshold = 0.35) => {
    if (!el) return;
    if (still || !hasIO) { cb(); return; }
    const io = new IntersectionObserver((list) => {
      if (list.some((en) => en.isIntersecting)) { io.disconnect(); cb(); }
    }, { threshold });
    io.observe(el);
  };

  /* Zahlen zählen hoch, sobald sie sichtbar sind */
  $$('[data-count]').forEach((el) => {
    const to = Number(el.dataset.count);
    if (!still) el.textContent = '0';
    onSeen(el, () => tween(el, 0, to, 1600), 0.6);
  });

  /* Tabs mit Autoplay: läuft, solange sichtbar; nach Klick oder Tastatur übernimmt der Nutzer */
  const rotator = (wrap, tabs, ms, onShow) => {
    let cur = 0, timer = 0, seen = false, manual = still;
    wrap.style.setProperty('--ms', ms + 'ms');
    const arm = () => {
      clearTimeout(timer);
      const on = !manual && seen;
      wrap.classList.toggle('is-auto', on);
      const bar = $('[aria-selected="true"] > i', wrap);
      if (bar) { bar.style.animation = 'none'; void bar.offsetWidth; bar.style.animation = ''; }
      if (on) timer = setTimeout(() => show(cur + 1), ms);
    };
    const show = (i, focus) => {
      cur = (i + tabs.length) % tabs.length;
      tabs.forEach((t, k) => { const on = k === cur; t.setAttribute('aria-selected', String(on)); t.tabIndex = on ? 0 : -1; });
      if (focus) tabs[cur].focus();
      onShow(cur);
      arm();
    };
    tabs.forEach((t, k) => {
      t.addEventListener('click', () => { manual = true; show(k); });
      t.addEventListener('keydown', (e) => {
        const map = { ArrowRight: cur + 1, ArrowDown: cur + 1, ArrowLeft: cur - 1, ArrowUp: cur - 1, Home: 0, End: tabs.length - 1 };
        if (e.key in map) { e.preventDefault(); manual = true; show(map[e.key], true); }
      });
    });
    if (hasIO) new IntersectionObserver(([en]) => { seen = en.isIntersecting; arm(); }, { threshold: 0.4 }).observe(wrap);
    return show;
  };

  /* Rechner */
  const calc = $('.calc__grid');
  if (calc) {
    const per = Number(calc.dataset.per), avg = Number(calc.dataset.avg);
    const range = $('input[type="range"]', calc);
    const outN = $('[data-o="n"]', calc), outM = $('[data-o="m"]', calc), outY = $('[data-o="y"]', calc), note = $('[data-o="note"]', calc);
    let last = Math.round(avg * per);
    const update = () => {
      const n = Number(range.value);
      const month = Math.round(n * per);
      range.style.setProperty('--fill', ((n - range.min) / (range.max - range.min)) * 100 + '%');
      outN.textContent = n;
      tween(outM, last, month, 420);
      tween(outY, last * 12, month * 12, 420);
      last = month;
      const d = n - avg;
      note.textContent = d === 0 ? 'Genau der Schnitt unserer Partner.'
        : d > 0 ? (d >= 8 ? 'Das schaffen unsere besten Partner.' : 'Über dem Schnitt unserer Partner.')
        : 'Ein guter Einstieg, auch nebenberuflich.';
    };
    range.addEventListener('input', update);
    update();
  }

  /* Dashboard-Tour im Laptop */
  const dash = $('.dash');
  if (dash) {
    const tabs = $$('[role="tab"]', dash);
    const views = $$('.app__view', dash);
    const navs = $$('.app__nav [data-nav]', dash);
    const panel = $('#dash-panel');
    const toast = $('.app__toast', dash);
    const show = rotator(dash, tabs, 6000, (i) => {
      const v = tabs[i].dataset.view;
      views.forEach((el) => { const on = el.dataset.view === v; el.classList.toggle('is-on', on); el.setAttribute('aria-hidden', String(!on)); });
      navs.forEach((el) => el.classList.toggle('is-on', el.dataset.nav === v));
      if (panel) panel.setAttribute('aria-labelledby', tabs[i].id);
      const view = views.find((el) => el.dataset.view === v);
      if (toast && view && !still) {
        $('b', toast).textContent = view.dataset.toastTitle || '';
        $('span', toast).textContent = view.dataset.toastText || '';
        toast.classList.remove('is-pop'); void toast.offsetWidth; toast.classList.add('is-pop');
      }
    });
    onSeen(dash, () => show(0), 0.4);
  }

  /* Empfehlung: 35 von 100 Feldern leuchten auf, Stepper rechnet mit */
  const grid = $('.ref__grid');
  onSeen(grid, () => grid.classList.add('is-on'), 0.5);
  const ref = $('.ref__body');
  if (ref) {
    const bonus = Math.round(Number(ref.dataset.bonus));
    const outC = $('[data-o="count"]', ref), outS = $('[data-o="sum"]', ref);
    let count = Number(outC.textContent) || 3;
    $$('[data-step]', ref).forEach((b) => b.addEventListener('click', () => {
      const next = Math.max(1, Math.min(50, count + Number(b.dataset.step)));
      tween(outS, bonus * count, bonus * next, 380);
      count = next;
      outC.textContent = count;
    }));
  }

  /* Partnerstimmen */
  const voices = $('.voices');
  if (voices) {
    const tabs = $$('[role="tab"]', voices);
    const figs = $$('.voice', voices);
    rotator(voices, tabs, 8000, (i) => figs.forEach((f, k) => f.classList.toggle('is-active', k === i)));
  }

  /* „Meine Region anfragen“ springt direkt ins Feld Stadt oder Region */
  $$('[data-city]').forEach((a) => a.addEventListener('click', () => {
    setTimeout(() => $('#p-stadt')?.focus({ preventScroll: true }), still ? 0 : 700);
  }));
}
