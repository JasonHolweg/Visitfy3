<?php
/**
 * Visitfy3 – partials/footer.php · Design 2026 („v4“)
 * Fußzeile, Cookie-Hinweis (Einwilligung wie bisher als Cookie „visitfy_consent“), Skripte.
 * Seiten können $extraScripts (Pfade relativ zum Root) setzen.
 */
require_once __DIR__ . '/cms.php';
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/turnstile.php';
if (!isset($root)) $root = visitfy_site_root();

$footContent = visitfy_load_json(__DIR__ . '/../assets/data/content.json', []);
$footEmail = (string)visitfy_get($footContent, 'footer.contact_email', 'info@visitfy.de');
$footHome = visitfy_page_url('home');
?>
<footer class="foot light">
  <div class="foot__top"><?= vf_svg('logo-stacked') ?><p><?= vf_e(visitfy_split_lines((string)visitfy_get($footContent, 'footer.brand_text', 'Ihre Location. Virtuell erlebt.'))[0] ?? 'Ihre Location. Virtuell erlebt.') ?></p></div>
  <div class="foot__cols">
    <div><h3>Visitfy</h3><ul>
      <li><a href="<?= vf_e($footHome) ?>#rundgaenge">Rundgänge</a></li>
      <li><a href="<?= vf_e(visitfy_page_url('about')) ?>">Über uns</a></li>
      <li><a href="<?= vf_e(visitfy_page_url('partner')) ?>">Partner werden</a></li>
      <li><a href="<?= vf_e(visitfy_page_url('faq')) ?>">FAQ</a></li>
      <li><a href="<?= vf_e(visitfy_page_url('kontakt')) ?>">Kontakt</a></li>
    </ul></div>
    <div><h3>Kontakt</h3><ul>
      <li>Flensburger Str. 25, 24976 Handewitt</li>
      <li><a href="tel:+4915206955260">+49 1520 6955260</a></li>
      <li><a href="mailto:<?= vf_e($footEmail) ?>"><?= vf_e($footEmail) ?></a></li>
      <li><a href="https://www.instagram.com/visitfy.de/" rel="noopener noreferrer">Instagram</a> · <a href="https://www.facebook.com/people/Visitfy/61567271012669/" rel="noopener noreferrer">Facebook</a></li>
    </ul></div>
    <div><h3>Rechtliches</h3><ul>
      <li><a href="<?= vf_e(visitfy_page_url('impressum')) ?>">Impressum</a></li>
      <li><a href="<?= vf_e(visitfy_page_url('datenschutz')) ?>">Datenschutz</a></li>
    </ul></div>
  </div>
  <p class="foot__legal">© <?= (int)date('Y') ?> Visitfy · <?= vf_e((string)visitfy_get($footContent, 'footer.website_by_prefix', 'Webseite von')) ?> <a href="<?= vf_e((string)visitfy_get($footContent, 'footer.website_by_url', 'https://jasonholweg.de')) ?>"><?= vf_e((string)visitfy_get($footContent, 'footer.website_by_name', 'Jason Holweg')) ?></a></p>
</footer>

<div class="cookie" id="cookie" role="dialog" aria-label="Cookie-Einstellungen" hidden>
  <p>Für die beste Nutzererfahrung verwenden wir Cookies. <a href="<?= vf_e(visitfy_page_url('datenschutz')) ?>">Mehr erfahren</a></p>
  <div class="cookie__btns"><button class="btn btn--dark" type="button" data-consent="1">Alle akzeptieren</button><button class="btn btn--line" type="button" data-consent="0">Nur notwendige</button></div>
</div>

<?php if (visitfy_turnstile_is_enabled()): ?>
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<?php endif; ?>
<script src="<?= vf_e(vf_asset('assets/js/site.js')) ?>" defer></script>
<?php foreach (($extraScripts ?? []) as $extraScript): ?>
<script src="<?= vf_e(vf_asset((string)$extraScript)) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
