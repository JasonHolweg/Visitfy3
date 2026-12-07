<?php
/**
 * Visitfy3 – 404.php
 * Fehlerseite für Adressen, die es nicht gibt (ErrorDocument 404 in .htaccess). Design 2026.
 */
http_response_code(404);
require __DIR__ . '/partials/cms.php';
$root = visitfy_site_root();
$pageTitle = 'Seite nicht gefunden | Visitfy';
$pageDesc  = 'Diese Seite gibt es auf visitfy.de nicht (mehr).';
$pageRobots = 'noindex, follow';
$noCanonical = true;

require __DIR__ . '/partials/head.php';
require __DIR__ . '/partials/header.php';
?>
<main id="main-content">
  <section class="nf">
    <p class="nf__num" aria-hidden="true">404</p>
    <h1>Diese Seite gibt es nicht.</h1>
    <p>Vielleicht wurde sie verschoben. Hier geht es weiter:</p>
    <div class="nf__cta">
      <a class="btn" href="<?= vf_e(visitfy_page_url('home')) ?>">Zur Startseite</a>
      <a class="link" href="<?= vf_e(visitfy_page_url('kontakt')) ?>">Rundgang anfragen</a>
      <a class="link" href="<?= vf_e(visitfy_page_url('partner')) ?>">Partner werden</a>
    </div>
  </section>
</main>

<?php require __DIR__ . '/partials/footer.php'; ?>
