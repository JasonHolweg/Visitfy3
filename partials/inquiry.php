<?php
/**
 * Visitfy3 – partials/inquiry.php · Design 2026
 * Die eine Anfrage-Sektion: Startseite (#kontakt) und /kontakt zeigen genau dasselbe Formular.
 * Felder: Name, E-Mail, Nachricht (optional), Datenschutz. Versand an pages/kontakt.php.
 *
 * Variablen (optional):
 *   $inqTag    'h1' auf /kontakt, sonst 'h2'
 *   $inqClass  zusätzliche Klasse der Sektion (z. B. 'contact--page')
 *   $inqState  ['sent' => bool, 'error' => string, 'old' => [feld => wert]] – nur ohne JavaScript (Antwort von kontakt.php)
 */
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/formguard.php';
require_once __DIR__ . '/turnstile.php';

$inqTag = ($inqTag ?? 'h2') === 'h1' ? 'h1' : 'h2';
$inqState = $inqState ?? ['sent' => false, 'error' => '', 'old' => []];
$inqOld = static fn(string $k): string => empty($inqState['sent']) ? vf_e((string)($inqState['old'][$k] ?? '')) : '';
$inqOk = 'Danke! Ihre Anfrage ist da. Wir melden uns in unter 24 Stunden.';
?>
<section class="contact<?= !empty($inqClass) ? ' ' . vf_e($inqClass) : '' ?>" id="kontakt" aria-labelledby="contact-h">
  <div class="up">
    <<?= $inqTag ?> class="h2" id="contact-h">Bereit für Ihren Rundgang?</<?= $inqTag ?>>
    <p class="contact__sub">Kostenloses Angebot. Antwort in unter 24&nbsp;Stunden.</p>
    <p class="contact__direct"><a href="tel:+4915206955260">+49 1520 6955260</a><a href="mailto:info@visitfy.de">info@visitfy.de</a></p>
  </div>
  <form class="form up" action="<?= vf_e(visitfy_page_url('kontakt')) ?>" method="post" data-ajax data-ok="<?= vf_e($inqOk) ?>" novalidate>
    <div class="hp" aria-hidden="true"><label for="hp_website">Website</label><input type="text" id="hp_website" name="hp_website" tabindex="-1" autocomplete="off"></div>
    <input type="hidden" name="ft" value="<?= vf_e(visitfy_formguard_token('kontakt')) ?>">
    <label class="field"><span>Name</span><input name="name" autocomplete="name" maxlength="120" required value="<?= $inqOld('name') ?>"></label>
    <label class="field"><span>E-Mail</span><input type="email" name="email" autocomplete="email" maxlength="200" required value="<?= $inqOld('email') ?>"></label>
    <label class="field field--wide"><span>Was möchten Sie zeigen? <em>optional</em></span><textarea name="nachricht" rows="2" maxlength="3000"><?= $inqOld('nachricht') ?></textarea></label>
    <label class="check"><input type="checkbox" name="dsgvo" value="1" required<?= empty($inqState['sent']) && !empty($inqState['old']['dsgvo']) ? ' checked' : '' ?>><span>Ich habe die <a href="<?= vf_e(visitfy_page_url('datenschutz')) ?>">Datenschutzhinweise</a> gelesen und bin mit der Verarbeitung meiner Angaben zur Bearbeitung der Anfrage einverstanden.</span></label>
    <?= visitfy_turnstile_widget() ?>
    <button class="btn" type="submit">Angebot anfragen</button>
<?php if (!empty($inqState['sent'])): ?>
    <p class="form__msg is-ok" role="status"><?= vf_e($inqOk) ?></p>
<?php elseif (($inqState['error'] ?? '') !== ''): ?>
    <p class="form__msg is-err" role="status"><?= vf_e((string)$inqState['error']) ?></p>
<?php else: ?>
    <p class="form__msg" role="status" hidden></p>
<?php endif; ?>
  </form>
</section>
