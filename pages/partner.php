<?php
/**
 * Visitfy3 – pages/partner.php · Design 2026 („v4“)
 * Partner-werden Seite: Zahl und Netzwerk-Karte, freie Bundesländer, Verdienst-Rechner,
 * Partner-Dashboard im 3D-Laptop, Empfehlungsprogramm, Partnerstimmen, FAQ, Formular.
 * Zahlen + Standorte: partials/partner-network.php
 */
require __DIR__ . '/../partials/cms.php';
require_once __DIR__ . '/../partials/formguard.php';
require_once __DIR__ . '/../partials/turnstile.php';
require_once __DIR__ . '/../partials/ui.php';
$root = visitfy_site_root();
$canonicalPath = visitfy_page_url('partner');
$contentConfig = visitfy_load_json(__DIR__ . '/../assets/data/content.json', []);
$net = require __DIR__ . '/../partials/partner-network.php';
$map = require __DIR__ . '/../partials/germany-map-paths.php';
$voicesRaw = require __DIR__ . '/../partials/partner-testimonials.php';

$h = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$c = static fn(string $key, string $default): string => htmlspecialchars((string)visitfy_get($contentConfig, 'partner.' . $key, $default), ENT_QUOTES, 'UTF-8');
$eur = static fn(float $v): string => number_format($v, 0, ',', '.');

$partners   = (int)$net['stats']['partners'];
$avgRevenue = (int)$net['stats']['avg_revenue'];
$avgTours   = (int)$net['stats']['avg_tours'];
$perTour    = $avgTours > 0 ? $avgRevenue / $avgTours : 0;
$refPct     = (int)$net['referral']['percent'];
$refSales   = (int)$net['referral']['sales'];
$refPerSale = $perTour * $refPct / 100;
$refBonus   = $refPerSale * $refSales;

$activeNames  = array_column($net['active'], 'name');
$openNames    = array_column($net['open'], 'name');
$activeStates = array_values(array_unique(array_column($net['active'], 'region')));
$regions      = count($activeStates);
$stateCount   = count($net['states']);
$freeStates   = array_values(array_diff($net['states'], $activeStates));
$prio = array_flip($net['states_priority'] ?? []);
usort($freeStates, static fn($a, $b) => ($prio[$a] ?? 99) <=> ($prio[$b] ?? 99));
$freeCount = count($freeStates);

$hq = $net['active'][0];
foreach ($net['active'] as $p) { if (!empty($p['hq'])) { $hq = $p; break; } }
[$mapW, $mapH] = array_map('floatval', array_slice(explode(' ', $map['viewbox']), 2));
$pct = static fn(float $v, float $total): string => (string)round($v / $total * 100, 2);

/* Bogen von der Zentrale (Flensburg) zu jedem Partner */
$arc = static function (array $from, array $to): string {
    $mx = ($from['x'] + $to['x']) / 2;
    $my = ($from['y'] + $to['y']) / 2;
    $dx = $to['x'] - $from['x'];
    $dy = $to['y'] - $from['y'];
    $len = max(1, sqrt($dx * $dx + $dy * $dy));
    $bend = min(90, $len * 0.22);
    $cx = $mx + (-$dy / $len) * $bend;
    $cy = $my + ($dx / $len) * $bend;
    return sprintf('M%.1f %.1fQ%.1f %.1f %.1f %.1f', $from['x'], $from['y'], $cx, $cy, $to['x'], $to['y']);
};

$listDe = static function (array $items): string {
    if (count($items) < 2) return implode('', $items);
    $last = array_pop($items);
    return implode(', ', $items) . ' und ' . $last;
};

/* Beispielwerte für das Dashboard (aus den echten Durchschnitten abgeleitet) */
$demoRefDone    = round($refPerSale * $refSales);   // geworbener Partner, beide Verkäufe erledigt
$demoRefHalf    = round($refPerSale);               // geworbener Partner, erster Verkauf erledigt
$demoRefTotal   = $demoRefDone + $demoRefHalf;

/* Rechner-Skala: Beschriftungen exakt auf ihren Wert setzen */
$rangeMin = 1;
$rangeMax = 30;
$rangePos = static function (int $v) use ($rangeMin, $rangeMax): string {
    $f = ($v - $rangeMin) / ($rangeMax - $rangeMin);
    // Daumen ist 24 px breit: Position entspricht der Daumenmitte
    return sprintf('calc(%.3f%% + %.2fpx)', $f * 100, 12 - $f * 24);
};

/* Partnerstimmen: live nur vollständige, freigegebene Einträge.
   Platzhalter erscheinen ausschließlich in der lokalen Vorschau (Umgebungsvariable VISITFY_PREVIEW=1). */
$voicePreview = getenv('VISITFY_PREVIEW') === '1';
$voicePrompts = [
    'Wie bist du zu Visitfy gekommen, und was hat sich seitdem verändert?',
    'Wie schnell hattest du deine ersten Kunden?',
    'Was gefällt dir an der Arbeit als Partner am meisten?',
    'Wie erlebst du den Support und das Dashboard im Alltag?',
    'Was würdest du jemandem sagen, der überlegt, Partner zu werden?',
];
$voiceThumb = static function (array $v, string $foto): string {
    $thumb = ltrim(trim((string)($v['thumb'] ?? '')), '/');
    $file = ($thumb !== '' && is_file(__DIR__ . '/../' . $thumb)) ? $thumb : ltrim($foto, '/');
    return $file . '?v=' . (int)@filemtime(__DIR__ . '/../' . $file);
};
$voices = [];
$voicesReal = 0;
foreach ($voicesRaw as $i => $v) {
    $foto = trim((string)($v['foto'] ?? ''));
    $complete = !empty($v['freigegeben'])
        && trim((string)($v['name'] ?? '')) !== ''
        && trim((string)($v['zitat'] ?? '')) !== ''
        && (int)($v['umsatz'] ?? 0) > 0
        && $foto !== '' && is_file(__DIR__ . '/../' . ltrim($foto, '/'));
    if ($complete) {
        $voices[] = [
            'name' => trim((string)$v['name']), 'stadt' => trim((string)($v['stadt'] ?? '')), 'seit' => trim((string)($v['seit'] ?? '')),
            'alter' => (int)($v['alter'] ?? 0),
            'zitat' => trim((string)$v['zitat']), 'umsatz' => (int)round((int)$v['umsatz'], -2),
            'foto' => ltrim($foto, '/') . '?v=' . (int)@filemtime(__DIR__ . '/../' . ltrim($foto, '/')), 'platzhalter' => false,
            'thumb' => $voiceThumb($v, $foto),
            'alt' => trim((string)($v['foto_alt'] ?? '')),
        ];
        $voicesReal++;
    } elseif ($voicePreview) {
        $voices[] = [
            'name' => 'Name folgt', 'stadt' => trim((string)($v['stadt'] ?? '')) ?: 'Stadt folgt', 'seit' => 'Partner seit …', 'alter' => 0, 'thumb' => '', 'alt' => '',
            'zitat' => 'Platzhalter für das Zitat. Frage dazu: ' . $voicePrompts[$i % count($voicePrompts)],
            'umsatz' => 0, 'foto' => '', 'platzhalter' => true,
        ];
    }
}
$voiceSilhouette = '<svg viewBox="0 0 64 64" aria-hidden="true" focusable="false"><circle cx="32" cy="24" r="11"/><path d="M12 58c1.5-11 9.5-18 20-18s18.5 7 20 18z"/></svg>';

/* FAQ: sichtbar auf der Seite UND als FAQPage-Schema (beides muss identisch sein) */
$faq = [
    [
        'q' => 'Wie viel verdienen Visitfy-Partner?',
        'a' => 'Unsere ' . $partners . ' aktiven Partner machen im Schnitt ' . $eur($avgRevenue) . ' € Umsatz pro Monat (Stand ' . $net['stand'] . '). Das entspricht rund ' . $avgTours . ' verkauften 360°-Rundgängen im Monat bzw. ca. ' . $eur($perTour) . ' € Umsatz pro Rundgang. Einige Partner liegen deutlich darüber. Es handelt sich um Umsatz, nicht um Gewinn; das Ergebnis hängt von deinem Einsatz und deiner Region ab.',
    ],
    [
        'q' => 'In welchen Städten gibt es schon Visitfy-Partner?',
        'a' => 'Aktuell gibt es Visitfy-Partner in ' . $listDe($activeNames) . '. Das sind ' . $partners . ' Standorte in ' . $regions . ' Bundesländern.',
    ],
    [
        'q' => 'Wo sucht Visitfy neue Partner?',
        'a' => 'Überall, wo es noch keinen Visitfy-Partner gibt. In ' . $freeCount . ' von ' . $stateCount . ' Bundesländern ist bisher kein einziger Partner aktiv: ' . $listDe($freeStates) . '. Besonders im Süden suchen wir gerade, zum Beispiel in ' . $listDe($openNames) . '.',
    ],
    [
        'q' => 'Brauche ich viel Startkapital?',
        'a' => 'Nein. Du brauchst kein Büro, kein Lager und keine teure Ausstattung. Was zählt, sind dein Einsatz und dein Wille, wirklich loszulegen.',
    ],
    [
        'q' => 'Was ist das Visitfy Partner-Dashboard?',
        'a' => 'Jeder Partner erhält ein eigenes Dashboard mit Buchhaltungsfunktionen: Du schreibst dort deine Rechnungen, legst Firmen bzw. Kunden an und empfiehlst weitere Partner.',
    ],
    [
        'q' => 'Wie funktioniert das Empfehlungsprogramm?',
        'a' => 'Wenn du einen neuen Partner für Visitfy gewinnst, erhältst du ' . $refPct . ' % vom Umsatz seiner ersten ' . $refSales . ' Verkäufe. Bei einem durchschnittlichen Rundgangswert sind das rund ' . $eur($refBonus) . ' € pro geworbenem Partner.',
    ],
    [
        'q' => 'Wie werde ich Visitfy-Partner?',
        'a' => 'Fülle das Formular auf dieser Seite aus und nenne uns deine Stadt oder Region. Wir melden uns persönlich bei dir und vereinbaren ein unverbindliches Erstgespräch.',
    ],
];

$pageTitle = 'Partner werden bei Visitfy | 360°-Rundgänge verkaufen';
$pageDesc  = 'Visitfy-Partner machen im Schnitt ' . $eur($avgRevenue) . ' € Umsatz im Monat mit rund ' . $avgTours . ' 360°-Rundgängen. ' . $partners . ' Partner deutschlandweit, viele Regionen sind noch frei, vor allem im Süden.';
$pageOgImg = 'assets/img/og-partner.png';
$navCurrent = 'partner';
$navCta = ['Partner werden', '#partner-form'];

$pageUrl = visitfy_page_url('partner', true);
require_once __DIR__ . '/../partials/schema.php';
$webPage = visitfy_schema_webpage($pageUrl, $pageTitle, $pageDesc, [
    ['Start', visitfy_page_url('home', true)],
    ['Partner werden', $pageUrl],
]);
$webPage['primaryImageOfPage'] = VISITFY_SITE_URL . '/' . $pageOgImg;
$jsonLd = [[
    '@context' => 'https://schema.org',
    '@graph' => [
        visitfy_schema_organization($contentConfig),
        visitfy_schema_website(),
        $webPage,
        visitfy_schema_faq($faq, $pageUrl . '#faq'),
    ],
]];


/* Karte: beschriftete Orte (Rest ohne Namen, damit sich nichts überlappt); l = Name links vom Punkt */
$labelsOn = ['Flensburg' => 'r', 'Kiel' => 'r', 'Hamburg' => 'r', 'Hannover' => 'r', 'Osnabrück' => 'l', 'Berlin-Neukölln' => 'r', 'Hanau' => 'r', 'Stuttgart' => 'r'];
$labelsOpen = ['München' => 'r', 'Nürnberg' => 'r', 'Regensburg' => 'r', 'Karlsruhe' => 'l', 'Freiburg' => 'l'];
$mapLabel = static function (array $p, int $i, string $side, bool $open) use ($mapW, $mapH): string {
    $name = str_starts_with($p['name'], 'Berlin') ? 'Berlin' : $p['name'];
    return '<span class="pmap__l' . ($open ? ' pmap__l--open' : '') . ($side === 'l' ? ' pmap__l--left' : '') . '" style="left:'
        . round($p['x'] / $mapW * 100, 2) . '%;top:' . round($p['y'] / $mapH * 100, 2) . '%;--i:' . $i . '">' . vf_e($name) . '</span>';
};
$voiceImg = static function (array $v): array {
    $file = strtok($v['foto'], '?');
    return [pathinfo((string)$file, PATHINFO_FILENAME), $file];
};

require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/header.php';
?>
<main id="main-content">

<!-- 1 · HERO: die Zahl und das Netzwerk -->
<section class="ph" id="start" aria-labelledby="ph-h">
  <div class="ph__copy">
    <h1 class="ph__h1" id="ph-h">
      <span class="ph__k">Unsere Partner machen im Schnitt</span>
      <span class="ph__num"><span data-count="<?= $avgRevenue ?>"><?= $eur($avgRevenue) ?></span>&nbsp;€</span>
      <span class="ph__k">Umsatz. Jeden Monat.<sup><a href="#fussnote" aria-label="Hinweis zu den Zahlen">*</a></sup></span>
    </h1>
    <p class="ph__sub">Mit rund <?= $avgTours ?> verkauften Rundgängen. Du bringst den Einsatz mit, wir das System.</p>
    <div class="ph__cta">
      <a class="btn" href="#partner-form">Jetzt Partner werden</a>
      <a class="link" href="#rechner">Was ist für dich drin?</a>
    </div>
    <dl class="ph__stats">
      <div><dt>Aktive Partner</dt><dd><?= $partners ?></dd></div>
      <div><dt>Ø Rundgänge im Monat</dt><dd><?= $avgTours ?></dd></div>
      <div><dt>Ø Umsatz pro Rundgang</dt><dd>~<?= $eur($perTour) ?>&nbsp;€</dd></div>
      <div><dt>Empfehlungsprämie</dt><dd><?= $refPct ?>&nbsp;%</dd></div>
    </dl>
  </div>
  <figure class="ph__map" id="pw-map">
    <div class="pmap" role="img" aria-label="Deutschlandkarte mit <?= $partners ?> Visitfy-Partnern von Flensburg bis Stuttgart. Freie Regionen unter anderem in <?= $h($listDe($openNames)) ?>."><svg class="map" viewBox="<?= $h($map['viewbox']) ?>" aria-hidden="true" focusable="false"><?= vf_dots_map($net) ?></svg><?php
      foreach ($net['active'] as $i => $p) { if (isset($labelsOn[$p['name']])) echo $mapLabel($p, $i, $labelsOn[$p['name']], false); }
      foreach ($net['open'] as $i => $p) { if (isset($labelsOpen[$p['name']])) echo $mapLabel($p, $i, $labelsOpen[$p['name']], true); }
    ?></div>
    <figcaption class="map__legend"><span>Partner</span><span>frei</span></figcaption>
  </figure>
</section>

<!-- 2 · FREIE BUNDESLÄNDER -->
<section class="pfree light" aria-labelledby="free-h">
  <p class="pfree__num up" aria-hidden="true"><?= $freeCount ?><small>von <?= $stateCount ?></small></p>
  <div class="up">
    <h2 class="h2" id="free-h"><span class="vh"><?= $freeCount ?> von <?= $stateCount ?> </span>Bundesländern haben noch keinen Visitfy-Partner.</h2>
    <p class="pfree__list"><?= $h($listDe($freeStates)) ?>.</p>
    <p class="pfree__sub">Wer dort jetzt startet, ist in seiner Region der Erste.</p>
    <a class="btn btn--dark" href="#partner-form" data-city>Meine Region anfragen</a>
  </div>
</section>

<!-- 3 · RECHNER -->
<section class="calc" id="rechner" aria-labelledby="calc-h">
  <h2 class="h2 up" id="calc-h">Was ist für dich drin?</h2>
  <div class="calc__grid up" data-per="<?= $h(round($perTour, 3)) ?>" data-avg="<?= $avgTours ?>">
    <div class="calc__ctl">
      <label class="calc__label" for="calc-n">Verkaufte Rundgänge pro Monat</label>
      <output class="calc__n" for="calc-n" data-o="n"><?= $avgTours ?></output>
      <div class="calc__range">
        <input type="range" id="calc-n" min="<?= $rangeMin ?>" max="<?= $rangeMax ?>" step="1" value="<?= $avgTours ?>" aria-describedby="calc-fine">
        <span class="calc__avg" style="left:<?= $rangePos($avgTours) ?>" aria-hidden="true">Ø Partner</span>
      </div>
      <div class="calc__scale" aria-hidden="true"><?php foreach ([1, 10, 20, 30] as $tick): ?><span style="left:<?= $rangePos($tick) ?>"><?= $tick ?></span><?php endforeach; ?></div>
    </div>
    <div class="calc__out">
      <p class="calc__row"><span class="calc__k">Umsatz pro Monat</span><span class="calc__v"><span data-o="m"><?= $eur($avgRevenue) ?></span>&nbsp;€</span></p>
      <p class="calc__row"><span class="calc__k">Umsatz pro Jahr</span><span class="calc__v calc__v--y"><span data-o="y"><?= $eur($avgRevenue * 12) ?></span>&nbsp;€</span></p>
      <p class="calc__note" data-o="note" aria-live="polite">Genau der Schnitt unserer Partner.</p>
    </div>
  </div>
  <p class="calc__fine" id="calc-fine">Beispielrechnung mit Ø ~<?= $eur($perTour) ?>&nbsp;€ Umsatz pro Rundgang. Umsatz, nicht Gewinn. Keine Verdienstgarantie.</p>
</section>

<!-- 4 · DASHBOARD im 3D-Laptop -->
<section class="dash light" id="dashboard" aria-labelledby="dash-h">
  <div class="dash__head up">
    <h2 class="h2" id="dash-h">Dein Business.<br>Ein Dashboard.</h2>
    <p class="dash__sub">Rechnungen, Kunden und Empfehlungen an einem Ort. Kein Excel-Chaos, keine Zusatzsoftware.</p>
  </div>
  <div class="dash__scene">
    <div class="dev dash__laptop" data-tilt><?= vf_device('laptop',
      '<div class="scr app" id="dash-panel" role="tabpanel" aria-labelledby="dtab-invoices">'
      . '<div class="app__nav" aria-hidden="true"><span class="app__brand">' . vf_svg('logo-mark') . 'Partner</span>'
      . '<span data-nav="invoices" class="is-on">Rechnungen</span><span data-nav="companies">Firmen</span><span data-nav="referrals">Empfehlungen</span><span>Einstellungen</span></div>'
      . '<div class="app__main">'
      . '<div class="app__view is-on" data-view="invoices" data-toast-title="Rechnung bezahlt" data-toast-text="Hotel Fördeblick · 790 €">'
      . '<div class="app__head"><b>Rechnungen</b><span>Oktober 2026</span><em>+ Neue Rechnung</em></div>'
      . '<div class="app__kpis"><div><small>Umsatz Oktober</small><b>8.560 €</b><i class="pos">+12 % zum Vormonat</i></div><div><small>Bezahlt</small><b>7.870 €</b><i>11 Rechnungen</i></div><div><small>Offen</small><b>690 €</b><i>1 Rechnung</i></div></div>'
      . '<svg class="app__chart" viewBox="0 0 300 80" preserveAspectRatio="none" aria-hidden="true"><path d="M0 68 C30 64 45 60 70 55 S110 50 130 42 S175 40 195 30 S245 22 300 8 V80 H0Z" fill="rgba(255,255,255,.08)"/><path d="M0 68 C30 64 45 60 70 55 S110 50 130 42 S175 40 195 30 S245 22 300 8" fill="none" stroke="#fff" stroke-width="1.6" vector-effect="non-scaling-stroke"/></svg>'
      . '<div class="app__rows"><div><span>RE-2026-041</span><span>Hotel Fördeblick</span><span>790 €</span><i class="ok">Bezahlt</i></div><div><span>RE-2026-040</span><span>Autohaus Nordlicht</span><span>690 €</span><i>Offen</i></div><div><span>RE-2026-039</span><span>Physio am Hafen</span><span>640 €</span><i class="ok">Bezahlt</i></div><div><span>RE-2026-038</span><span>Weingut am Hang</span><span>820 €</span><i class="ok">Bezahlt</i></div></div></div>'
      . '<div class="app__view" data-view="companies" aria-hidden="true" data-toast-title="Firma angelegt" data-toast-text="Café Hafenblick · Flensburg">'
      . '<div class="app__head"><b>Firmen</b><span>24 Kunden</span><em>+ Firma anlegen</em></div><div class="app__search">Firmen durchsuchen …</div>'
      . '<div class="app__rows app__rows--c"><div class="is-new"><span>Café Hafenblick</span><span>Gastronomie</span><span>Flensburg</span><i>Neu</i></div><div><span>Hotel Fördeblick</span><span>Hotel</span><span>Glücksburg</span><i></i></div><div><span>Autohaus Nordlicht</span><span>Autohaus</span><span>Schleswig</span><i></i></div><div><span>Physio am Hafen</span><span>Praxis</span><span>Kiel</span><i></i></div><div><span>Weingut am Hang</span><span>Weingut</span><span>Rheingau</span><i></i></div></div></div>'
      . '<div class="app__view" data-view="referrals" aria-hidden="true" data-toast-title="Prämie gutgeschrieben" data-toast-text="Mia K. · 1. Verkauf · ' . $eur($demoRefHalf) . ' €">'
      . '<div class="app__head"><b>Empfehlungen</b><span>2 geworbene Partner</span><em>Partner empfehlen</em></div>'
      . '<div class="app__kpis app__kpis--two"><div><small>Prämien gesamt</small><b>' . $eur($demoRefTotal) . ' €</b><i class="pos">' . $refPct . ' % der ersten ' . $refSales . ' Verkäufe</i></div><div><small>Geworbene Partner</small><b>2</b><i>1 davon komplett</i></div></div>'
      . '<div class="app__rows app__rows--c"><div><span>Jonas P.</span><span class="app__steps" aria-label="2 von 2 Verkäufen"><b class="on"></b><b class="on"></b></span><span>' . $eur($demoRefDone) . ' €</span><i class="ok">Abgeschlossen</i></div>'
      . '<div><span>Mia K.</span><span class="app__steps" aria-label="1 von 2 Verkäufen"><b class="on"></b><b></b></span><span>' . $eur($demoRefHalf) . ' €</span><i>1 von ' . $refSales . '</i></div></div></div>'
      . '<div class="app__toast" aria-hidden="true"><div><b>Rechnung bezahlt</b><span>Hotel Fördeblick · 790 €</span></div></div>'
      . '</div></div>', '16 / 10') ?></div>
  </div>
  <div class="dash__nav">
    <div class="dash__tabs" role="tablist" aria-label="Funktionen des Partner-Dashboards">
      <button class="tab" type="button" role="tab" id="dtab-invoices" aria-controls="dash-panel" aria-selected="true" data-view="invoices"><i></i>Rechnungen schreiben<small>Sehen, was offen und was bezahlt ist.</small></button>
      <button class="tab" type="button" role="tab" id="dtab-companies" aria-controls="dash-panel" aria-selected="false" tabindex="-1" data-view="companies"><i></i>Firmen anlegen<small>Alle Kunden an einem Ort.</small></button>
      <button class="tab" type="button" role="tab" id="dtab-referrals" aria-controls="dash-panel" aria-selected="false" tabindex="-1" data-view="referrals"><i></i>Partner empfehlen<small>Prämien immer im Blick.</small></button>
    </div>
    <p class="dash__cap">Beispielansicht mit Demodaten</p>
  </div>
</section>

<!-- 5 · EMPFEHLUNG -->
<section class="ref" id="empfehlung" aria-labelledby="ref-h">
  <div class="ref__big up">
    <p class="ref__pct"><span data-count="<?= $refPct ?>"><?= $refPct ?></span>&nbsp;%</p>
    <p class="ref__claim">vom Umsatz der ersten <?= $refSales ?> Verkäufe jedes Partners, den du wirbst.</p>
    <div class="ref__grid" aria-hidden="true"><?php for ($k = 0; $k < 100; $k++) echo $k < $refPct ? '<i class="on" style="--k:' . $k . '"></i>' : '<i></i>'; ?></div>
  </div>
  <div class="ref__body up" data-bonus="<?= $h(round($refBonus, 2)) ?>">
    <h2 class="h2" id="ref-h">Empfiehl Visitfy.<br>Verdien mit.</h2>
    <table class="ref__table">
      <caption class="vh">Beispiel: Empfehlungsprämie pro geworbenem Partner</caption>
      <thead><tr><th scope="col">Posten</th><th scope="col">Umsatz</th><th scope="col">Satz</th><th scope="col">Prämie</th></tr></thead>
      <tbody>
<?php for ($s = 1; $s <= $refSales; $s++): ?>
        <tr><th scope="row"><?= $s ?>. Verkauf<span class="ref__long"> deines geworbenen Partners</span></th><td>~<?= $eur($perTour) ?>&nbsp;€</td><td><?= $refPct ?>&nbsp;%</td><td>~<?= $eur($refPerSale) ?>&nbsp;€</td></tr>
<?php endfor; ?>
      </tbody>
      <tfoot><tr><th scope="row" colspan="3">Deine Prämie pro geworbenem Partner</th><td>≈&nbsp;<?= $eur($refBonus) ?>&nbsp;€</td></tr></tfoot>
    </table>
    <div class="ref__step">
      <span>Bei</span>
      <span class="stepper"><button type="button" data-step="-1" aria-label="Einen Partner weniger">−</button><output data-o="count" aria-live="polite">3</output><button type="button" data-step="1" aria-label="Einen Partner mehr">+</button></span>
      <span>geworbenen Partnern</span>
      <b class="ref__sum">≈&nbsp;<span data-o="sum"><?= $eur(round($refBonus) * 3) ?></span>&nbsp;€</b>
    </div>
    <p class="ref__fine">Gerechnet mit dem Ø-Umsatz von ~<?= $eur($perTour) ?>&nbsp;€ pro Rundgang.</p>
  </div>
</section>

<?php if ($voices): ?>
<!-- 6 · PARTNERSTIMMEN (partials/partner-testimonials.php) -->
<section class="voices white" id="stimmen" aria-labelledby="voices-h">
  <h2 class="h2 up" id="voices-h">Das sagen unsere Partner.</h2>
  <div class="voices__stage">
<?php foreach ($voices as $i => $v): [$slug, $file] = $voiceImg($v); $alt = $v['alt'] !== '' ? $v['alt'] : $v['name'] . ', Visitfy-Partner' . ($v['stadt'] !== '' ? ' in ' . $v['stadt'] : ''); ?>
    <figure class="voice<?= $i === 0 ? ' is-active' : '' ?>" id="voice-<?= $i ?>" role="tabpanel" aria-labelledby="vtab-<?= $i ?>">
      <?= $v['foto'] === '' ? '' : (vf_has_img('partner/' . $slug, 800)
          ? vf_pic('partner/' . $slug, [480, 800], ['class' => 'voice__img', 'alt' => $alt, 'sizes' => '(max-width: 760px) 100vw, 36vw', 'w' => 800, 'h' => 1000, 'lqip' => true])
          : '<img class="voice__img" src="' . $h($root . $v['foto']) . '" alt="' . $h($alt) . '" width="800" height="1000" loading="lazy" decoding="async">') ?>
      <div class="voice__body">
        <p class="voice__num"><?= $v['umsatz'] > 0 ? 'ca. ' . $eur($v['umsatz']) . '&nbsp;€' : 'x.xxx&nbsp;€' ?><small>Ø Umsatz pro Monat<a href="#fussnote" aria-label="Hinweis zu den Zahlen">*</a></small></p>
        <div><blockquote><p>„<?= $h($v['zitat']) ?>“</p></blockquote><figcaption><b><?= $h($v['name']) ?></b><span><?= $h(implode(' · ', array_filter([$v['alter'] > 0 ? $v['alter'] . ' Jahre' : '', $v['seit'], $v['stadt']]))) ?></span></figcaption></div>
      </div>
    </figure>
<?php endforeach; ?>
  </div>
  <div class="voices__tabs" role="tablist" aria-label="Partnerstimmen">
<?php foreach ($voices as $i => $v): [$slug] = $voiceImg($v); $thumb = is_file(__DIR__ . '/../assets/img/v4/partner/' . $slug . '-thumb.webp') ? vf_asset('assets/img/v4/partner/' . $slug . '-thumb.webp') : $root . ($v['thumb'] !== '' ? $v['thumb'] : $v['foto']); ?>
    <button class="tab vtab" type="button" role="tab" id="vtab-<?= $i ?>" aria-controls="voice-<?= $i ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"<?= $i === 0 ? '' : ' tabindex="-1"' ?> aria-label="<?= $h(implode(', ', array_filter([$v['name'], $v['stadt']]))) ?>"><i></i><?php if ($v['foto'] !== ''): ?><img src="<?= $h($thumb) ?>" alt="" width="120" height="120" loading="lazy" decoding="async"><?php endif; ?><span aria-hidden="true"><?= $h($v['stadt'] !== '' ? $v['stadt'] : strtok($v['name'], ' ')) ?></span></button>
<?php endforeach; ?>
  </div>
  <p class="voices__note"><?= $voicesReal === count($voices) ? 'Echte Partner, eigene Angaben: Zitate und Umsätze stammen von den Partnern selbst und sind gerundet. Umsatz, nicht Gewinn.' : 'Vorschau mit Platzhaltern. Live erscheinen nur Partnerstimmen, die in partials/partner-testimonials.php freigegeben sind.' ?></p>
</section>
<?php endif; ?>

<!-- 7 · WARUM VISITFY (Texte aus dem Admin) -->
<section class="why light" aria-labelledby="partner-proof-heading">
  <h2 class="h2 up" id="partner-proof-heading">Was du von uns bekommst.</h2>
  <ul class="why__list up">
    <li><h3><?= $c('card_1_title', 'Funktionierendes System') ?></h3><p>Getestet, verfeinert, wiederholt. Du startest mit dem, was wirkt.</p></li>
    <li><h3><?= $c('card_2_title', 'Geringes Startkapital') ?></h3><p>Kein Büro, kein Lager, keine teure Ausstattung.</p></li>
    <li><h3><?= $c('card_3_title', 'Nicht allein. Nie.') ?></h3><p>Fragen gehen direkt an uns. Persönlich, ohne Ticketsystem.</p></li>
  </ul>
</section>

<!-- 8 · FAQ (identisch mit FAQPage-Schema) -->
<section class="faq white" id="faq" aria-labelledby="pw-faq-title">
  <h2 class="h2 up" id="pw-faq-title">Alles zur Partnerschaft</h2>
  <div class="faq__list">
<?php foreach ($faq as $f): ?>
    <details><summary><?= $h($f['q']) ?><i aria-hidden="true"></i></summary><div class="faq__a"><p><?= $h($f['a']) ?></p></div></details>
<?php endforeach; ?>
  </div>
</section>

<!-- 9 · FORMULAR -->
<section class="contact" id="partner-form" aria-labelledby="partner-form-heading">
  <div class="up">
    <h2 class="h2" id="partner-form-heading"><?= $c('form_title', 'Lass uns sprechen.') ?></h2>
    <p class="contact__sub">Zuverlässig, kommunikativ und Lust auf etwas Eigenes? Dann melde dich. Wir rufen persönlich zurück.</p>
    <p class="contact__direct"><a href="tel:+4915206955260">+49 1520 6955260</a><a href="mailto:info@visitfy.de">info@visitfy.de</a></p>
  </div>
  <form class="form up" action="<?= $h($root) ?>pages/partner-handler.php" method="post" data-ajax data-ok="Danke! Wir melden uns persönlich bei dir." novalidate>
    <div class="hp" aria-hidden="true"><label for="hp_website">Website</label><input type="text" id="hp_website" name="hp_website" tabindex="-1" autocomplete="off"></div>
    <input type="hidden" name="ft" value="<?= $h(visitfy_formguard_token('partner')) ?>">
    <label class="field"><span>Name</span><input name="name" autocomplete="name" maxlength="120" required></label>
    <label class="field"><span>E-Mail</span><input type="email" name="email" autocomplete="email" maxlength="200" required></label>
    <label class="field field--wide"><span>Stadt oder Region</span><input name="stadt" id="p-stadt" autocomplete="address-level2" maxlength="120" placeholder="z. B. München" required></label>
    <label class="field field--wide"><span>Nachricht <em>optional</em></span><textarea name="nachricht" rows="2" maxlength="3000"></textarea></label>
    <label class="check"><input type="checkbox" name="dsgvo" value="1" required><span>Ich habe die <a href="<?= $h(visitfy_page_url('datenschutz')) ?>">Datenschutzhinweise</a> gelesen und bin mit der Verarbeitung meiner Angaben zur Bearbeitung der Anfrage einverstanden.</span></label>
    <?= visitfy_turnstile_widget() ?>
    <button class="btn" type="submit"><?= $c('form_submit_text', 'Jetzt Partner werden') ?></button>
    <p class="form__msg" role="status" hidden></p>
  </form>
  <p class="fine" id="fussnote">* Durchschnittswerte aller <?= $partners ?> aktiven Visitfy-Partner, Stand <?= $h($net['stand']) ?>. Angegeben ist Umsatz, nicht Gewinn. Einzelne Partner liegen darüber oder darunter; das Ergebnis hängt von persönlichem Einsatz und Region ab. Keine Verdienstgarantie.<?php if ($voicesReal > 0): ?> Umsätze in den Partnerstimmen: eigene Angaben der jeweiligen Partner, gerundet.<?php endif; ?></p>
</section>

</main>

<?php require __DIR__ . '/../partials/footer.php'; ?>
