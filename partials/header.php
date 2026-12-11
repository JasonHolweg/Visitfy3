<?php
/**
 * Visitfy3 – partials/header.php · Design 2026 („v4“)
 * Schmale Leiste über allen Seiten: Logo, Links, Knopf; auf dem Handy Menü im Vollbild.
 * Optional vor dem Einbinden:
 *   $navCurrent  'home' | 'partner' | 'about' | 'faq' | 'kontakt'  (markiert den Link)
 *   $navCta      ['Beschriftung', 'Ziel']  (Standard: Angebot anfragen → /kontakt bzw. #kontakt auf der Startseite)
 */
require_once __DIR__ . '/cms.php';
require_once __DIR__ . '/ui.php';
if (!isset($root)) $root = visitfy_site_root();

$navCurrent = $navCurrent ?? '';
$homeUrl = visitfy_page_url('home');
$navLinks = [
    ['Rundgänge', $homeUrl . '#rundgaenge', ''],
    ['Ergebnisse', $homeUrl . '#ergebnisse', ''],
    ['Über uns', visitfy_page_url('about'), 'about'],
    ['Partner werden', visitfy_page_url('partner'), 'partner'],
    ['FAQ', visitfy_page_url('faq'), 'faq'],
];
if (!isset($navCta)) {
    $navCta = ['Angebot anfragen', $navCurrent === 'home' ? '#kontakt' : visitfy_page_url('kontakt')];
}
$cur = static fn(string $key): string => ($key !== '' && $key === $navCurrent) ? ' aria-current="page"' : '';
?>
<body>
<a class="vh" href="#main-content">Zum Inhalt springen</a>

<header class="nav">
  <a class="nav__logo" href="<?= vf_e($homeUrl) ?>" aria-label="Visitfy – Startseite"><?= vf_svg('logo-stacked') ?></a>
  <nav aria-label="Hauptnavigation">
    <ul class="nav__links">
<?php foreach ($navLinks as [$label, $href, $key]): ?>
      <li><a href="<?= vf_e($href) ?>"<?= $cur($key) ?>><?= vf_e($label) ?></a></li>
<?php endforeach; ?>
    </ul>
  </nav>
  <a class="btn nav__cta" href="<?= vf_e($navCta[1]) ?>"><?= vf_e($navCta[0]) ?></a>
  <button class="nav__menu" type="button" aria-expanded="false" aria-controls="menu" aria-label="Menü"><span><i></i><i></i></span></button>
</header>
<div class="menu" id="menu">
<?php foreach ($navLinks as [$label, $href, $key]): ?>
  <a href="<?= vf_e($href) ?>"<?= $cur($key) ?>><?= vf_e($label) ?></a>
<?php endforeach; ?>
  <a href="<?= vf_e(visitfy_page_url('kontakt')) ?>"<?= $cur('kontakt') ?>>Kontakt</a>
  <a href="tel:+4915206955260">+49 1520 6955260</a>
</div>
