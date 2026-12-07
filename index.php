<?php
/**
 * Visitfy3 – index.php
 * Main router: ?page=... with strict whitelist (LFI protection).
 * Default: homepage.
 */

/* ── Security: whitelisted pages ────────────────────────── */
$allowed = [
  'about'       => 'pages/about.php',
    'partner'     => 'pages/partner.php',
    'faq'         => 'pages/faq.php',
    'kontakt'     => 'pages/kontakt.php',
    'impressum'   => 'pages/impressum.php',
    'datenschutz' => 'pages/datenschutz.php',
];

$page = isset($_GET['page']) ? (string)$_GET['page'] : '';

require __DIR__ . '/partials/cms.php';

if ($page !== '' && isset($allowed[$page])) {
    /* Alte Adressen wie /index.php?page=faq dauerhaft auf die sauberen URLs umleiten */
    if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
        header('Location: ' . visitfy_page_url($page), true, 301);
        exit;
    }
    require __DIR__ . '/' . $allowed[$page];
    exit;
}


/* ── Startseite · Design 2026 („v4“) ─────────────────────── */
require_once __DIR__ . '/partials/turnstile.php';
require_once __DIR__ . '/partials/ui.php';
require_once __DIR__ . '/partials/formguard.php';
$root = visitfy_site_root();

$contentConfig = visitfy_load_json(__DIR__ . '/assets/data/content.json', []);
$pageTitle = (string)visitfy_get($contentConfig, 'seo.home_title', '360°-Rundgang erstellen lassen für Ihr Unternehmen | Visitfy');
$pageDesc  = (string)visitfy_get($contentConfig, 'seo.home_desc', 'Virtuelle 360°-Rundgänge für Gastronomie, Hotels, Praxen, Immobilien und Handel – vor Ort aufgenommen, schnell online, für Ihre Website und Google.');

require_once __DIR__ . '/partials/schema.php';
$canonicalPath = visitfy_page_url('home');
$pageOgImg = (string)visitfy_get($contentConfig, 'seo.og_image', '');
$jsonLd = [[
    '@context' => 'https://schema.org',
    '@graph' => [
        visitfy_schema_organization($contentConfig),
        visitfy_schema_website(),
        visitfy_schema_service(),
        visitfy_schema_webpage(visitfy_page_url('home', true), $pageTitle, $pageDesc),
    ],
]];

/* Hero: Rundgang der Buddha Lounge, randlos; wird beim Scrollen zum Laptop-Display */
$heroImg = 'tour-1VKyHfuxX8J';
$heroWidths = [640, 1024, 1440, 2000];
$heroSizes = '(max-aspect-ratio: 8/5) 160vh, 100vw';
$headExtra = vf_preload($heroImg, $heroWidths, $heroSizes);
$navCurrent = 'home';

/* Rundgänge (Admin › Rundgänge, tours.json) */
$tours = visitfy_load_json(__DIR__ . '/assets/data/tours.json', []);
$tourList = [];
foreach (array_values($tours) as $t) {
    $url = (string)($t['matterportUrl'] ?? '');
    $mid = vf_matterport_id($url);
    if ($mid === '' || !preg_match('#^https://my\.matterport\.com/show/\?m=[a-zA-Z0-9]+$#', $url)) continue;
    $tourList[] = [
        'id' => 't' . count($tourList),
        'mid' => $mid,
        'url' => $url,
        'title' => trim((string)($t['title'] ?? 'Rundgang')),
        'tag' => trim((string)($t['tag'] ?? '')),
    ];
}

/* Kundenlogos (Ordner assets/img/client-logos, gepflegt im Admin › Medien) */
$logoFiles = glob(__DIR__ . '/assets/img/client-logos/*.{png,jpg,jpeg,webp,svg}', GLOB_BRACE) ?: [];
natsort($logoFiles);
$norm = static function (string $s): string {
    $s = strtr(mb_strtolower($s), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'ø' => 'oe']);
    return preg_replace('/[^a-z0-9]+/', '', $s);
};
$logoScale = ['dan-bo-moebler' => .74, 'flora' => .7, 'wuestenrot' => .82, 'buddha-lounge' => 1.04];
$logos = [];
foreach ($logoFiles as $file) {
    $base = pathinfo($file, PATHINFO_FILENAME);
    $size = @getimagesize($file) ?: [320, 320];
    $ratio = $size[1] > 0 ? $size[0] / $size[1] : 1;
    $k = $logoScale[$base] ?? max(.68, min(1.04, 1 / sqrt(max(.2, $ratio))));
    $tokens = array_filter(explode('-', $base), static fn($x) => strlen($x) >= 4);
    $tokens[] = implode('', array_slice(explode('-', $base), 0, 2));
    $go = '';
    foreach ($tourList as $t) {
        foreach ($tokens as $tok) {
            if ($tok !== '' && strpos($norm($t['title']), $norm($tok)) !== false) { $go = $t['id']; break 2; }
        }
    }
    $logos[] = ['src' => 'assets/img/client-logos/' . rawurlencode(basename($file)), 'v' => (int)@filemtime($file), 'alt' => ucwords(str_replace('-', ' ', $base)), 'w' => (int)$size[0], 'h' => (int)$size[1], 'k' => $k, 'go' => $go];
}

/* Anzahl Rundgänge (KPI mit {rundgaenge} aus dem CRM oder fester Wert) */
$toursOnline = '';
if ($tc = vf_tours_count($contentConfig)) {
    $toursOnline = ($tc[1] ? 'Über ' : '') . number_format($tc[0], 0, ',', '.') . ' Rundgänge online.';
}

/* Ergebnisse + Kundenstimmen (Admin › Inhalte: Case Studies und Kundenstimmen, gleiche Reihenfolge) */
$cases = array_values((array)visitfy_get($contentConfig, 'cases.items', []));
$voices = array_values((array)visitfy_get($contentConfig, 'testimonials.items', []));
$results = [];
foreach (array_slice($cases, 0, 3) as $i => $c) {
    $value = trim((string)($c['stat1_value'] ?? ''));
    if ($value === '') continue;
    $voice = $voices[$i] ?? [];
    $results[] = [
        'value' => $value,
        'label' => trim((string)($c['stat1_label'] ?? '')),
        'quote' => vf_first_sentence(html_entity_decode((string)($voice['text'] ?? ''), ENT_QUOTES, 'UTF-8')),
        'who' => html_entity_decode(trim((string)($voice['author'] ?? ($c['title'] ?? ''))), ENT_QUOTES, 'UTF-8'),
    ];
}
$resultNum = static function (string $v): string {
    if (preg_match('/^([+\-−]?)\s*(\d{1,4})\s*(%?)$/u', $v, $m)) {
        return '<span data-to="' . (int)$m[2] . '" data-pre="' . vf_e($m[1]) . '">' . vf_e($m[1] . $m[2]) . '</span>' . ($m[3] !== '' ? '<small>%</small>' : '');
    }
    return vf_e($v);
};

/* FAQ (Admin › Inhalte › FAQ), sichtbar und als Schema */
$faqItems = (array)visitfy_get($contentConfig, 'faq.items', []);

/* Partner-Netzwerk für die Karte */
$net = require __DIR__ . '/partials/partner-network.php';

require __DIR__ . '/partials/head.php';
require __DIR__ . '/partials/header.php';
?>
<main id="main-content">

<!-- 1 · HERO: der Rundgang randlos, dann wird er zum Laptop-Display -->
<section class="hero" id="start" aria-labelledby="hero-h">
  <div class="hero__stage">
    <div class="hero__copy">
      <h1 class="hero__h1" id="hero-h"><span class="hero__kicker">360°-Rundgänge für Ihr Unternehmen</span><span class="hero__title">Treten Sie ein.</span></h1>
      <p class="hero__sub">Kunden sehen sich bei Ihnen um, bevor sie kommen. In maximal 5&nbsp;Tagen online.</p>
      <div class="hero__cta">
        <a class="btn" href="#kontakt">Kostenloses Angebot</a>
        <a class="link" href="#rundgaenge">Rundgänge ansehen</a>
      </div>
    </div>
    <div class="hero__scene" aria-hidden="true">
      <div class="dev hero__laptop" data-tilt><?= vf_device('laptop', vf_pic($heroImg, $heroWidths, ['class' => 'device__media', 'sizes' => $heroSizes, 'loading' => 'eager', 'prio' => 'high', 'w' => 2000, 'h' => 1125, 'lqip' => true]), '16 / 10') ?></div>
      <div class="dev hero__tablet" data-tilt><?= vf_device('tablet', vf_pic('tablet-dollhouse', [480, 800], ['class' => 'device__media', 'sizes' => '(max-width: 760px) 34vw, 17vw', 'prio' => 'low', 'loading' => 'eager', 'w' => 800, 'h' => 1046]), '2043 / 2672') ?></div>
      <div class="dev hero__phone" data-tilt><?= vf_device('phone', vf_pic('phone-dollhouse', [400, 640], ['class' => 'device__media', 'sizes' => '(max-width: 760px) 26vw, 12vw', 'prio' => 'low', 'loading' => 'eager', 'w' => 640, 'h' => 1391]), '1206 / 2622') ?></div>
    </div>
    <div class="hero__shade"></div>
    <p class="hero__tag">Auf jedem Gerät. <span>Ohne App.</span></p>
  </div>
</section>
<script>
<?= file_get_contents(__DIR__ . '/assets/js/hero.js') ?>
</script>

<?php if ($logos): ?>
<!-- 2 · LOGOS -->
<section class="logos" aria-labelledby="logos-h">
  <h2 class="logos__label up" id="logos-h"><?php if ($toursOnline !== ''): ?><b><?= vf_e($toursOnline) ?></b> Unter anderem für<?php else: ?>Bereits im Einsatz bei<?php endif; ?></h2>
  <ul class="logos__list up">
<?php foreach ($logos as $l): $img = '<img src="' . vf_e($root . $l['src'] . '?v=' . $l['v']) . '" alt="' . vf_e($l['alt']) . '" style="--k:' . round($l['k'], 2) . '" width="' . $l['w'] . '" height="' . $l['h'] . '" loading="lazy" decoding="async">'; ?>
    <li><?= $l['go'] !== '' ? '<a href="#rundgaenge" data-go="' . vf_e($l['go']) . '">' . $img . '</a>' : $img ?></li>
<?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<?php if ($results): ?>
<!-- 3 · ERGEBNISSE MIT STIMMEN -->
<section class="results light" id="ergebnisse" aria-labelledby="res-h">
  <h2 class="h2 up" id="res-h">Was ein Rundgang bringt.</h2>
  <div class="results__grid">
<?php foreach ($results as $r): ?>
    <figure class="result up">
      <p class="result__num"><?= $resultNum($r['value']) ?></p>
      <p class="result__label"><?= vf_e($r['label']) ?></p>
<?php if ($r['quote'] !== ''): ?>
      <blockquote class="result__quote"><p>„<?= vf_e($r['quote']) ?>“</p></blockquote>
<?php endif; ?>
      <figcaption class="result__who"><?= vf_e($r['who']) ?></figcaption>
    </figure>
<?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($tourList): ?>
<!-- 4 · RUNDGÄNGE: randlos, ein Klick und man steht drin -->
<section class="tours" id="rundgaenge" aria-labelledby="tours-h">
  <h2 class="tours__label" id="tours-h">Live-Rundgänge</h2>
  <p class="tours__hint">Echter Rundgang, kein Video.</p>
<?php foreach ($tourList as $i => $t):
  $poster = vf_has_img('tour-' . $t['mid'], 2000)
      ? vf_pic('tour-' . $t['mid'], [640, 1024, 1440, 2000], ['class' => 'tour__img', 'alt' => $t['title'] . ': Blick in den Rundgang', 'sizes' => '(max-aspect-ratio: 16/9) 178vh, 100vw', 'w' => 2000, 'h' => 1125, 'lqip' => true])
      : '<img class="tour__img" src="https://my.matterport.com/api/v1/player/models/' . vf_e($t['mid']) . '/thumb?width=1600&amp;dis=1" alt="' . vf_e($t['title']) . ': Blick in den Rundgang" width="1600" height="900" loading="lazy" decoding="async">';
?>
  <figure class="tour<?= $i === 0 ? ' is-active' : '' ?>" id="tour-<?= $t['id'] ?>" data-tour="<?= $t['id'] ?>" role="tabpanel" aria-labelledby="tab-<?= $t['id'] ?>">
    <?= $poster ?>
    <figcaption class="tour__cap"><?php if ($t['tag'] !== ''): ?><p class="tour__tag"><?= vf_e($t['tag']) ?></p><?php endif; ?><p class="tour__name"><?= vf_e($t['title']) ?></p><a class="btn" href="<?= vf_e($t['url']) ?>" data-embed="<?= vf_e($t['url'] . '&play=1&qs=1') ?>" data-title="360°-Rundgang <?= vf_e($t['title']) ?>" target="_blank" rel="noopener"><?= vf_cube() ?>Rundgang betreten</a></figcaption>
  </figure>
<?php endforeach; ?>
  <div class="tours__tabs" role="tablist" aria-label="Rundgang wählen">
<?php foreach ($tourList as $i => $t): ?>
    <button class="tab" type="button" role="tab" id="tab-<?= $t['id'] ?>" aria-controls="tour-<?= $t['id'] ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"<?= $i === 0 ? '' : ' tabindex="-1"' ?>><i></i><?= vf_e($t['title']) ?><?php if ($t['tag'] !== ''): ?><small><?= vf_e($t['tag']) ?></small><?php endif; ?></button>
<?php endforeach; ?>
  </div>
  <button class="btn tours__close" type="button" hidden>Rundgang schließen</button>
</section>
<?php endif; ?>

<!-- 5 · FOTO ODER RUNDGANG: Ausschnitt wird zum ganzen Raum -->
<section class="reveal" id="vergleich" aria-labelledby="rev-h">
  <div class="reveal__stage">
    <div class="reveal__clip"><?= vf_pic('tour-ZvsmkQVy6qB', [640, 1024, 1440, 2000], ['class' => 'reveal__img', 'alt' => 'Gastraum von Little Jack’s und Flora mit Theke, Tischen und Wandmalerei', 'sizes' => '(max-aspect-ratio: 16/9) 178vh, 100vw', 'w' => 2000, 'h' => 1124, 'lqip' => true]) ?></div>
    <div class="reveal__frame" aria-hidden="true"></div>
    <div class="reveal__shade" aria-hidden="true"></div>
    <p class="reveal__a" aria-hidden="true">Ein Foto zeigt einen Ausschnitt.</p>
    <h2 class="reveal__b" id="rev-h"><span class="vh">Ein Foto zeigt einen Ausschnitt. </span>Ein Rundgang zeigt alles.</h2>
  </div>
</section>

<!-- 6 · SICHTBAR: Website und Google Maps -->
<section class="where light" id="sichtbar" aria-labelledby="where-h">
  <h2 class="h2 up" id="where-h">Da, wo Kunden suchen.</h2>
  <div class="where__scene">
    <figure class="where__item where__item--web"><div class="dev" data-tilt><?= vf_device('browser',
      '<div class="scr site"><div class="site__nav"><b>Ihr Unternehmen</b><i></i><i></i><i></i></div><p class="site__h">Schauen Sie sich um.</p>'
      . '<div class="site__tour">' . vf_pic($heroImg, [640, 1024], ['sizes' => '(max-width: 760px) 90vw, 46vw', 'w' => 1024, 'h' => 576]) . '<span>' . vf_cube() . 'Rundgang starten</span></div>'
      . '<div class="site__lines"><i></i><i></i><i></i></div></div>', '16 / 10.4', 'graphit', 'ihr-unternehmen.de') ?></div><figcaption class="where__cap">Auf Ihrer Website<span>Eingebunden mit einer Zeile Code</span></figcaption></figure>
    <figure class="where__item where__item--maps"><div class="dev" data-tilt><?= vf_device('phone',
      '<div class="scr maps"><svg viewBox="0 0 100 216" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><rect width="100" height="216" fill="#e9e6df"/><rect x="54" y="10" width="30" height="22" fill="#cfe1c6"/><path d="M74 118 L106 104 L106 220 L86 220 Z" fill="#c4d9e8"/><path d="M-6 44 L106 74 M-6 128 L106 98 M30 -6 L46 222 M76 -6 L62 222" stroke="#fff" stroke-width="5" fill="none"/><path d="M-6 164 L106 152 M12 -6 L20 222 M-6 92 L40 104" stroke="#fff" stroke-width="2.4" fill="none"/></svg>'
      . '<i class="maps__pin"></i><div class="maps__sheet"><i class="maps__grab"></i><p class="maps__name">Ihr Unternehmen</p><p class="maps__meta">Restaurant · Geöffnet</p>'
      . '<div class="maps__photos"><div class="maps__ph">' . vf_pic($heroImg, [640], ['sizes' => '160px', 'w' => 640, 'h' => 360, 'style' => 'object-position:30% 60%']) . '<b>360°</b></div><div class="maps__ph">' . vf_pic($heroImg, [640], ['sizes' => '120px', 'w' => 640, 'h' => 360, 'style' => 'object-position:88% 80%']) . '</div></div>'
      . '<div class="maps__act"><span>Route</span><span>Anrufen</span><span>Website</span></div></div></div>', '9 / 19.5', 'graphit') ?></div><figcaption class="where__cap">In Google Maps<span>Im Unternehmensprofil</span></figcaption></figure>
  </div>
</section>

<!-- 7 · ABLAUF -->
<section class="steps white" id="ablauf" aria-labelledby="steps-h">
  <figure class="steps__photo">
    <?= vf_team_pic($contentConfig, ['sizes' => '(max-width: 860px) 100vw, 50vw']) ?>
    <figcaption>Kristian Meister, Visitfy</figcaption>
  </figure>
  <div class="steps__body">
    <h2 class="h2 up" id="steps-h">In 5 Tagen online.</h2>
    <ol class="steps__list up">
      <li><b>Gespräch</b><span>Wir klären Ziele und Aufnahmetag. Kostenlos.</span></li>
      <li><b>Aufnahme</b><span>Wir scannen Ihre Räume vor Ort und stören dabei kaum.</span></li>
      <li><b>Online</b><span>Spätestens 5&nbsp;Tage danach, auf Ihrer Website und bei Google.</span></li>
    </ol>
    <a class="btn btn--dark" href="#kontakt">Termin anfragen</a>
  </div>
</section>

<!-- 8 · PARTNER -->
<section class="partner" id="partner" aria-labelledby="partner-h">
  <div class="up">
    <h2 class="h2" id="partner-h">Rundgänge verkaufen?<br>Werden Sie Partner.</h2>
    <p class="partner__sub"><b><?= (int)$net['stats']['partners'] ?> Partner</b> in Deutschland. Freie Regionen vor allem im Süden.</p>
    <a class="btn" href="<?= vf_e(visitfy_page_url('partner')) ?>">Partner werden</a>
  </div>
  <figure class="up">
    <svg class="map" viewBox="0 0 560 760" role="img" aria-label="Deutschlandkarte mit <?= (int)$net['stats']['partners'] ?> Partnerstandorten von Flensburg bis Stuttgart und freien Regionen im Süden"><?= vf_dots_map($net) ?><text x="239" y="46.6">Flensburg</text></svg>
    <figcaption class="map__legend"><span>Partner</span><span>frei</span></figcaption>
  </figure>
</section>

<?php if ($faqItems): ?>
<!-- 9 · FAQ -->
<section class="faq light" id="faq" aria-labelledby="faq-h">
  <h2 class="h2 up" id="faq-h">Häufige Fragen</h2>
  <div class="faq__list">
<?php foreach ($faqItems as $f): ?>
    <details><summary><?= vf_e((string)($f['question'] ?? '')) ?><i aria-hidden="true"></i></summary><div class="faq__a"><?= (string)($f['answer'] ?? '') ?></div></details>
<?php endforeach; ?>
  </div>
  <?php visitfy_schema_print([visitfy_schema_faq($faqItems, visitfy_page_url('home', true) . '#faq')]); ?>
</section>
<?php endif; ?>

<!-- 10 · KONTAKT -->
<section class="contact" id="kontakt" aria-labelledby="contact-h">
  <div class="up">
    <h2 class="h2" id="contact-h">Bereit für Ihren Rundgang?</h2>
    <p class="contact__sub">Kostenloses Angebot. Antwort in unter 24&nbsp;Stunden.</p>
    <p class="contact__direct"><a href="tel:+4915206955260">+49 1520 6955260</a><a href="mailto:info@visitfy.de">info@visitfy.de</a></p>
  </div>
  <form class="form up" action="<?= vf_e(visitfy_page_url('kontakt')) ?>" method="post" data-ajax data-ok="Danke! Ihre Anfrage ist da. Wir melden uns in unter 24 Stunden." novalidate>
    <div class="hp" aria-hidden="true"><label for="hp_website_home">Website</label><input type="text" id="hp_website_home" name="hp_website" tabindex="-1" autocomplete="off"></div>
    <input type="hidden" name="ft" value="<?= vf_e(visitfy_formguard_token('kontakt')) ?>">
    <label class="field"><span>Name</span><input name="name" autocomplete="name" maxlength="120" required></label>
    <label class="field"><span>E-Mail</span><input type="email" name="email" autocomplete="email" maxlength="200" required></label>
    <label class="field field--wide"><span>Was möchten Sie zeigen? <em>optional</em></span><textarea name="nachricht" rows="2" maxlength="3000"></textarea></label>
    <label class="check"><input type="checkbox" name="dsgvo" value="1" required><span>Ich habe die <a href="<?= vf_e(visitfy_page_url('datenschutz')) ?>">Datenschutzhinweise</a> gelesen und bin mit der Verarbeitung meiner Angaben zur Bearbeitung der Anfrage einverstanden.</span></label>
    <?= visitfy_turnstile_widget() ?>
    <button class="btn" type="submit">Angebot anfragen</button>
    <p class="form__msg" role="status" hidden></p>
  </form>
</section>

</main>

<?php require __DIR__ . '/partials/footer.php'; ?>
