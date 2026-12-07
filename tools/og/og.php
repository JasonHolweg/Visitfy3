<?php
/**
 * Visitfy3 – tools/og/og.php · Vorlage für die Vorschaubilder beim Teilen (1200 × 630)
 * Nur lokal: tools/og/make.py ruft die Seite über einen lokalen PHP-Server auf und macht Screenshots
 * nach assets/img/og/<seite>.jpg. Wird nie deployt (NEVER_DEPLOY_PREFIX in ops/build-package.py).
 *   ?p=home | partner | kontakt | faq | ueber-uns
 */
require __DIR__ . '/../../partials/cms.php';
require_once __DIR__ . '/../../partials/ui.php';
$root = visitfy_site_root();
$page = (string)($_GET['p'] ?? 'home');
$net = require __DIR__ . '/../../partials/partner-network.php';
$content = visitfy_load_json(__DIR__ . '/../../assets/data/content.json', []);
$tours = vf_tours_count($content);
$font = static fn(int $w): string => "@font-face{font-family:Inter;font-weight:$w;font-display:block;src:url('{$root}assets/fonts/inter-latin-$w.woff2') format('woff2')}";
$faqQ = ['Was kostet ein 360°-Rundgang?', 'Wie lange dauert die Erstellung?', 'Wo kann ich den Rundgang einbinden?', 'Für welche Branchen eignet er sich?'];

$copy = [
    'home'      => ['360°-Rundgänge für Ihr Unternehmen', 'Treten Sie ein.', 'Kunden sehen sich bei Ihnen um, bevor sie kommen.'],
    'partner'   => ['Visitfy-Partnerprogramm', 'Werde Partner.<br>In deiner Region.', (int)$net['stats']['partners'] . ' Partner in Deutschland. Freie Regionen vor allem im Süden.'],
    'kontakt'   => ['Kostenloses Angebot', 'Bereit für Ihren Rundgang?', 'Antwort in unter 24 Stunden. In höchstens 5 Tagen online.'],
    'faq'       => ['Antworten', 'Häufige Fragen.', 'Kosten, Ablauf, Einbindung und Branchen auf einen Blick.'],
    'ueber-uns' => ['Über uns', 'Über Visitfy.', '360°-Rundgänge aus dem Raum Flensburg, mit Partnern in ganz Deutschland.'],
][$page] ?? null;
if ($copy === null) {
    http_response_code(404);
    exit('unbekannte Seite');
}
?><!DOCTYPE html>
<html lang="de"><head><meta charset="utf-8">
<link rel="stylesheet" href="<?= vf_e(vf_asset('assets/css/site.css')) ?>">
<style>
<?= $font(400), $font(500), $font(600) ?>
html,body{margin:0;width:1200px;height:630px;overflow:hidden;background:#000}
.og{position:relative;width:1200px;height:630px;overflow:hidden;background:#000;color:#f5f5f7;font-family:Inter,system-ui,sans-serif}
.og__brand{position:absolute;left:64px;top:56px;width:150px;color:#fff}
.og__brand svg{display:block;width:100%;height:auto}
.og__copy{position:absolute;left:64px;bottom:96px;width:530px}
.og--partner .og__copy{width:640px}
.og__k{margin:0 0 14px;font-size:24px;font-weight:500;letter-spacing:-.02em;color:#a1a1a6}
.og__h{margin:0;font-size:76px;font-weight:600;line-height:.96;letter-spacing:-.05em}
.og__sub{margin:22px 0 0;max-width:30ch;font-size:24px;line-height:1.3;letter-spacing:-.02em;color:#a1a1a6}
.og__url{position:absolute;left:64px;bottom:44px;margin:0;font-size:18px;font-weight:500;color:#6e6e73}
.og__art{position:absolute;inset:0;pointer-events:none}
.og__art .dev{position:absolute}
.og .device{--fy:0px}
.og .device__glare{opacity:.6}
.og__map{position:absolute;right:70px;top:48px;width:370px}
.og__map .map{max-height:none;width:100%}
.og__nums{position:absolute;right:64px;top:150px;display:grid;gap:30px;text-align:right}
.og__nums b{display:block;font-size:96px;font-weight:600;line-height:.9;letter-spacing:-.055em}
.og__nums span{display:block;margin-top:8px;font-size:22px;font-weight:500;color:#a1a1a6}
.og__faq{position:absolute;right:64px;top:150px;width:470px;border-top:1px solid rgba(255,255,255,.16)}
.og__faq p{display:flex;justify-content:space-between;gap:20px;margin:0;padding:19px 0;border-bottom:1px solid rgba(255,255,255,.16);font-size:22px;font-weight:500;letter-spacing:-.015em}
.og__faq p::after{content:"+";color:#a1a1a6;font-weight:400}
</style></head><body>
<div class="og og--<?= vf_e($page) ?>">
  <div class="og__brand"><?= vf_svg('logo-lockup') ?></div>
  <div class="og__copy">
    <p class="og__k"><?= vf_e($copy[0]) ?></p>
    <h1 class="og__h"><?= $copy[1] ?></h1>
    <p class="og__sub"><?= vf_e($copy[2]) ?></p>
  </div>
  <p class="og__url">visitfy.de</p>
  <div class="og__art">
<?php if ($page === 'home'): ?>
    <div class="dev" style="--dw:470px;left:668px;top:132px"><?= vf_device('laptop', vf_pic('tour-1VKyHfuxX8J', [1024], ['class' => 'device__media', 'sizes' => '1024px', 'loading' => 'eager']), '16 / 10') ?></div>
    <div class="dev" style="--dw:100px;left:628px;top:262px;z-index:3"><?= vf_device('phone', vf_pic('phone-dollhouse', [400], ['class' => 'device__media', 'sizes' => '400px', 'loading' => 'eager']), '1206 / 2622') ?></div>
    <div class="dev" style="--dw:150px;left:1030px;top:258px;z-index:2"><?= vf_device('tablet', vf_pic('tablet-dollhouse', [480], ['class' => 'device__media', 'sizes' => '480px', 'loading' => 'eager']), '2043 / 2672') ?></div>
<?php elseif ($page === 'partner'): ?>
    <div class="og__map"><svg class="map" viewBox="0 0 560 760" aria-hidden="true"><?= vf_dots_map($net) ?></svg></div>
<?php elseif ($page === 'kontakt'): ?>
    <div class="dev" style="--dw:500px;left:650px;top:128px"><?= vf_device('browser',
      '<div class="scr site"><div class="site__nav"><b>Ihr Unternehmen</b><i></i><i></i><i></i></div><p class="site__h">Schauen Sie sich um.</p>'
      . '<div class="site__tour">' . vf_pic('tour-PTjezkPkGXU', [1024], ['sizes' => '1024px', 'loading' => 'eager']) . '<span>' . vf_cube() . 'Rundgang starten</span></div>'
      . '<div class="site__lines"><i></i><i></i><i></i></div></div>', '16 / 10.4', 'graphit', 'ihr-unternehmen.de') ?></div>
<?php elseif ($page === 'faq'): ?>
    <div class="og__faq"><?php foreach ($faqQ as $q): ?><p><?= vf_e($q) ?></p><?php endforeach; ?></div>
<?php else: ?>
    <div class="og__nums">
<?php if ($tours): ?>      <div><b><?= vf_e(number_format($tours[0], 0, ',', '.') . ($tours[1] ? '+' : '')) ?></b><span>umgesetzte Rundgänge</span></div>
<?php endif; ?>      <div><b><?= (int)$net['stats']['partners'] ?></b><span>Partner in Deutschland</span></div>
    </div>
<?php endif; ?>
  </div>
</div>
</body></html>
