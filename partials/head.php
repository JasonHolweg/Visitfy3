<?php
/**
 * Visitfy3 – partials/head.php
 * Outputs <head> content.
 * Variables expected (with defaults):
 *   $pageTitle     string
 *   $pageDesc      string
 *   $pageOgImg     string (optional, Standard assets/img/og/home.jpg – erzeugt mit tools/og/make.py)
 *   $root          string (Pfad-Präfix, i. d. R. visitfy_site_root() = '/')
 *   $canonicalPath string (optional, z. B. visitfy_page_url('faq'))
 *   $noCanonical   bool   (optional, z. B. 404-Seite)
 *   $pageRobots    string (optional)
 *   $jsonLd        array  (optional, Liste von JSON-LD-Objekten aus partials/schema.php)
 *   $pageSchemaKey string (alt, nur noch Rückfall: 'impressum' | 'datenschutz' … → visitfy_render_jsonld() aus cms.php)
 *   $headExtra     string (optional, z. B. Preload für das Hero-Bild aus vf_preload())
 */
require_once __DIR__ . '/cms.php';
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/stats.php';
visitfy_stats_log_request();

if (!isset($root))      $root      = '';
if (!isset($pageTitle)) $pageTitle = 'Visitfy | 360° Rundgänge für moderne Unternehmen';
if (!isset($pageDesc))  $pageDesc  = 'Visitfy entwickelt professionelle 360° virtuelle Rundgänge für Unternehmen jeder Branche – realistisch, hochwertig und sofort einsatzbereit.';
if (!isset($pageOgImg) || $pageOgImg === '' || $pageOgImg === 'assets/img/og-home.png') $pageOgImg = 'assets/img/og/home.jpg';
if (!isset($pageRobots)) $pageRobots = 'index, follow, max-image-preview:large, max-snippet:-1';
if (!isset($jsonLd))    $jsonLd    = [];

/* Kanonische URL: Seiten können $canonicalPath setzen, sonst aus der Request-URI. */
$siteUrl = VISITFY_SITE_URL;
if (!isset($canonicalPath)) {
    $canonicalPath = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $canonicalPath = preg_replace('#/index\.php$#', '/', $canonicalPath);
    if ($canonicalPath === '') $canonicalPath = '/';
}
$canonicalUrl = $siteUrl . $canonicalPath;
$ogImgAbs = $pageOgImg !== '' ? (preg_match('#^https?://#', $pageOgImg) ? $pageOgImg : $siteUrl . '/' . ltrim($pageOgImg, '/')) : '';
/* Neue Version eines Vorschaubilds = neue Adresse (Facebook, LinkedIn & Co. speichern Bilder lange) */
if ($ogImgAbs !== '' && !preg_match('#^https?://#', $pageOgImg) && is_file(dirname(__DIR__) . '/' . ltrim($pageOgImg, '/'))) {
    $ogImgAbs .= '?v=' . filemtime(dirname(__DIR__) . '/' . ltrim($pageOgImg, '/'));
}
$icon = static fn(string $path): string => htmlspecialchars($root . $path . (is_file(dirname(__DIR__) . '/' . $path) ? '?v=' . filemtime(dirname(__DIR__) . '/' . $path) : ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= htmlspecialchars($pageDesc, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="robots" content="<?= htmlspecialchars($pageRobots, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="author" content="Visitfy">
  <meta name="publisher" content="Visitfy">
  <meta name="theme-color" content="#000000">
<?php if (empty($noCanonical)): ?>
  <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
  <link rel="alternate" hreflang="de-DE" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
  <link rel="alternate" hreflang="x-default" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
<?php endif; ?>

  <!-- Open Graph -->
  <meta property="og:type"        content="website">
  <meta property="og:site_name"   content="Visitfy">
  <meta property="og:locale"      content="de_DE">
  <meta property="og:title"       content="<?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:description" content="<?= htmlspecialchars($pageDesc, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:url"         content="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
<?php if ($ogImgAbs): ?>
  <meta property="og:image"       content="<?= htmlspecialchars($ogImgAbs, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:image:alt"   content="<?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>">
<?php endif; ?>

  <!-- Twitter Card -->
  <meta name="twitter:card"        content="summary_large_image">
  <meta name="twitter:title"       content="<?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="twitter:description" content="<?= htmlspecialchars($pageDesc, ENT_QUOTES, 'UTF-8') ?>">
<?php if ($ogImgAbs): ?>
  <meta name="twitter:image"       content="<?= htmlspecialchars($ogImgAbs, ENT_QUOTES, 'UTF-8') ?>">
<?php endif; ?>

  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

  <!-- Favicon / Touch Icon -->
  <link rel="icon" href="<?= $icon('favicon.ico') ?>" sizes="48x48">
  <link rel="icon" href="<?= $icon('assets/img/icons/favicon.svg') ?>" type="image/svg+xml">
  <link rel="apple-touch-icon" href="<?= $icon('assets/img/icons/apple-touch-icon.png') ?>">
  <link rel="manifest" href="<?= $icon('site.webmanifest') ?>">

  <!-- Schrift Inter (400/500/600) lokal – keine Verbindung zu Google (DSGVO, schneller) -->
  <link rel="preload" href="<?= htmlspecialchars($root, ENT_QUOTES, 'UTF-8') ?>assets/fonts/inter-latin-400.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="<?= htmlspecialchars($root, ENT_QUOTES, 'UTF-8') ?>assets/fonts/inter-latin-600.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="<?= htmlspecialchars($root, ENT_QUOTES, 'UTF-8') ?>assets/fonts/inter-latin-500.woff2" as="font" type="font/woff2" crossorigin>
<?= isset($headExtra) ? '  ' . $headExtra . "\n" : '' ?>  <style>
    @font-face { font-family: 'Inter'; font-style: normal; font-weight: 400; font-display: swap; src: url('<?= htmlspecialchars($root, ENT_QUOTES, 'UTF-8') ?>assets/fonts/inter-latin-400.woff2') format('woff2'); }
    @font-face { font-family: 'Inter'; font-style: normal; font-weight: 500; font-display: swap; src: url('<?= htmlspecialchars($root, ENT_QUOTES, 'UTF-8') ?>assets/fonts/inter-latin-500.woff2') format('woff2'); }
    @font-face { font-family: 'Inter'; font-style: normal; font-weight: 600; font-display: swap; src: url('<?= htmlspecialchars($root, ENT_QUOTES, 'UTF-8') ?>assets/fonts/inter-latin-600.woff2') format('woff2'); }
  </style>

  <!-- Stylesheet (Design 2026, alle Seiten) -->
  <link rel="stylesheet" href="<?= htmlspecialchars(vf_asset('assets/css/site.css'), ENT_QUOTES, 'UTF-8') ?>">
  <script>document.documentElement.classList.add('js')</script>

  <!-- Strukturierte Daten (Schema.org JSON-LD) -->
<?php if ($jsonLd): ?>
<?php foreach ($jsonLd as $ld): ?>
  <script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php endforeach; ?>
<?php elseif (!empty($pageSchemaKey) && function_exists('visitfy_render_jsonld')): ?>
<?= visitfy_render_jsonld((string)$pageSchemaKey, (string)$pageTitle, (string)$pageDesc) ?>
<?php endif; ?>
</head>
