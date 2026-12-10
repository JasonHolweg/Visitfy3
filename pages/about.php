<?php
/**
 * Visitfy3 – pages/about.php
 * Über uns (Design 2026): Person, Zahlen, was uns auszeichnet. Texte aus dem Admin (about.*, team.*).
 */
require __DIR__ . '/../partials/cms.php';
require_once __DIR__ . '/../partials/ui.php';
$root = visitfy_site_root();
$canonicalPath = visitfy_page_url('about');

$contentConfig = visitfy_load_json(__DIR__ . '/../assets/data/content.json', []);

$aboutNetwork = require __DIR__ . '/../partials/partner-network.php';
$aboutPartners = (int)($aboutNetwork['stats']['partners'] ?? 0);
$pageTitle = 'Über Visitfy – 360°-Rundgänge aus dem Raum Flensburg';
$pageDesc  = 'Visitfy aus Handewitt bei Flensburg erstellt virtuelle 360°-Rundgänge für Unternehmen'
           . ($aboutPartners > 0 ? ' und arbeitet mit ' . $aboutPartners . ' Partnern in ganz Deutschland' : '')
           . '. Wer hinter Visitfy steht und wie wir arbeiten.';
require_once __DIR__ . '/../partials/schema.php';
$aboutUrl = visitfy_page_url('about', true);
$jsonLd = [[
    '@context' => 'https://schema.org',
    '@graph' => [
        visitfy_schema_organization($contentConfig),
        visitfy_schema_website(),
        array_merge(
            visitfy_schema_webpage($aboutUrl, $pageTitle, $pageDesc, [['Start', visitfy_page_url('home', true)], ['Über uns', $aboutUrl]]),
            ['@type' => 'AboutPage']
        ),
        [
            '@type'    => 'Person',
            '@id'      => VISITFY_SITE_URL . '/#kristian-meister',
            'name'     => (string)visitfy_get($contentConfig, 'team.kristian_name', 'Kristian Meister'),
            'jobTitle' => (string)visitfy_get($contentConfig, 'team.kristian_role', 'Geschäftsführer'),
            'worksFor' => ['@id' => visitfy_schema_org_id()],
        ],
    ],
]];

$aboutFeatures = visitfy_get($contentConfig, 'about.features', []);
if (!is_array($aboutFeatures)) $aboutFeatures = [];
$aboutPerfection = visitfy_get($contentConfig, 'about.perfection_points', []);
if (!is_array($aboutPerfection)) $aboutPerfection = [];

/* Zahlen: umgesetzte Rundgänge (Admin › KPI), Partner (Netzwerk), Lieferzeit */
$aboutTours = '';
if ($tc = vf_tours_count($contentConfig)) {
    $aboutTours = number_format($tc[0], 0, ',', '.') . ($tc[1] ? '+' : '');
}
$aboutFacts = array_values(array_filter([
    $aboutTours !== '' ? [$aboutTours, 'umgesetzte Rundgänge'] : null,
    $aboutPartners > 0 ? [(string)$aboutPartners, 'Partner in Deutschland'] : null,
    ['5 Tage', 'maximal, bis Ihr Rundgang online ist'],
]));
/* „Titel – Erklärung“ aus dem Admin in zwei Teile zerlegen */
$aboutTraits = [];
foreach ($aboutFeatures as $f) {
    $parts = preg_split('/\s+[–—-]\s+/u', trim((string)$f), 2);
    if ($parts[0] !== '') $aboutTraits[] = [$parts[0], $parts[1] ?? ''];
}
$navCurrent = 'about';

$pageOgImg = 'assets/img/og/ueber-uns.jpg';
require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/header.php';
?>
<main id="main-content">

<!-- Hero wie die Startseite: Text links unten, rechts ein sich drehender Raum aus Punkten (assets/js/hero.js) -->
<section class="hero about-hero" aria-labelledby="about-h">
  <div class="hero__orb" data-orb="cube" aria-hidden="true"><canvas></canvas></div>
  <p class="hero__deg" aria-hidden="true"><b data-orb-deg>0</b>°</p>
  <div class="hero__copy">
    <h1 class="hero__h1" id="about-h"><span class="hero__kicker"><?= vf_e((string)visitfy_get($contentConfig, 'about.eyebrow', 'Über uns')) ?></span><span class="hero__title"><?= vf_e((string)visitfy_get($contentConfig, 'about.title', 'Über Visitfy')) ?></span></h1>
    <p class="hero__sub about-hero__lead"><?= vf_e((string)visitfy_get($contentConfig, 'about.paragraph_1', 'Wir machen Ihre Location digital erlebbar.')) ?></p>
  </div>
</section>
<script>
<?= file_get_contents(__DIR__ . '/../assets/js/hero.js') ?>
</script>

<section class="about-who" aria-label="Wer hinter Visitfy steht">
  <figure class="about-hero__who up">
    <?= vf_team_pic($contentConfig, ['sizes' => '(max-width: 900px) 110px, 160px']) ?>
    <figcaption>
      <b><?= vf_e((string)visitfy_get($contentConfig, 'team.kristian_name', 'Kristian Meister')) ?></b>
      <span><?= vf_e((string)visitfy_get($contentConfig, 'team.kristian_role', 'Geschäftsführer')) ?></span>
<?php $who = trim((string)visitfy_get($contentConfig, 'team.kristian_text', '')); if ($who !== ''): ?>
      <p><?= vf_e($who) ?></p>
<?php endif; ?>
    </figcaption>
  </figure>
</section>

<section class="facts light" aria-label="Visitfy in Zahlen">
<?php foreach ($aboutFacts as [$num, $label]): ?>
  <div class="up"><b><?= vf_e($num) ?></b><span><?= vf_e($label) ?></span></div>
<?php endforeach; ?>
</section>

<?php if ($aboutTraits): ?>
<section class="traits white" aria-labelledby="traits-h">
  <h2 class="h2 up" id="traits-h"><?= vf_e((string)visitfy_get($contentConfig, 'about.features_title', 'Was uns auszeichnet')) ?></h2>
  <ul class="traits__list up">
<?php foreach ($aboutTraits as [$t, $d]): ?>
    <li><b><?= vf_e($t) ?></b><?php if ($d !== ''): ?><span><?= vf_e($d) ?></span><?php endif; ?></li>
<?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<section class="cta-band" aria-label="Kontakt">
  <h2 class="h2">Ihr Rundgang. In höchstens 5 Tagen online.</h2>
  <a class="btn" href="<?= vf_e(visitfy_page_url('kontakt')) ?>">Kostenloses Angebot</a>
</section>

</main>

<?php require __DIR__ . '/../partials/footer.php'; ?>
