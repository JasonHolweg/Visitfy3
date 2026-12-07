<?php
/**
 * Visitfy3 – pages/kontakt.php · Design 2026
 * Anfrageseite und zugleich Empfänger aller Anfrageformulare (Startseite und diese Seite).
 *
 * Schutz wie beim Partnerformular: Honeypot, Formular-Token mit Mindestzeit und Begrenzung pro Absender
 * (partials/formguard.php), Link-Spam-Filter, optional Turnstile. Keine Sitzung, kein Cookie.
 * Mit JavaScript schickt site.js das Formular per fetch (Accept: application/json) und bekommt JSON zurück;
 * ohne JavaScript wird die Seite mit einer Meldung neu angezeigt.
 *
 * Bis Phase 28 prüfte die Seite ein Sitzungs-CSRF-Token. Das Formular auf der Startseite hatte dieses Token nie,
 * deshalb endete jede Anfrage von der Startseite mit „Ungültige Anfrage“.
 */
require __DIR__ . '/../partials/cms.php';
require __DIR__ . '/../partials/mail.php';
require_once __DIR__ . '/../partials/turnstile.php';
require_once __DIR__ . '/../partials/formguard.php';
require_once __DIR__ . '/../partials/ui.php';

$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$wantsJson = $isPost && str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');

$root = visitfy_site_root();
$canonicalPath = visitfy_page_url('kontakt');
$contentConfig = visitfy_load_json(__DIR__ . '/../assets/data/content.json', []);
$pageTitle = '360°-Rundgang anfragen – kostenloses Angebot | Visitfy';
$pageDesc  = 'Angebot für Ihren virtuellen 360°-Rundgang anfragen: kostenlos und unverbindlich, Antwort in der Regel innerhalb von 24 Stunden an Werktagen.';
require_once __DIR__ . '/../partials/schema.php';
$kontaktUrl = visitfy_page_url('kontakt', true);
$jsonLd = [[
    '@context' => 'https://schema.org',
    '@graph' => [
        array_merge(
            visitfy_schema_webpage($kontaktUrl, $pageTitle, $pageDesc, [['Start', visitfy_page_url('home', true)], ['Kontakt', $kontaktUrl]]),
            ['@type' => 'ContactPage']
        ),
        visitfy_schema_organization($contentConfig),
        visitfy_schema_website(),
    ],
]];

$contactEmail = trim((string)visitfy_get($contentConfig, 'kontakt_text.email', visitfy_get($contentConfig, 'footer.contact_email', 'info@visitfy.de')));
if ($contactEmail === '') {
    $contactEmail = 'info@visitfy.de';
}

$mailConfig = visitfy_load_mail_config();
if (($mailConfig['MAILGUN_FROM_EMAIL'] ?? '') === '') {
    $mailConfig['MAILGUN_FROM_EMAIL'] = $contactEmail;
}
if (($mailConfig['MAILGUN_TO_EMAIL'] ?? '') === '') {
    $mailConfig['MAILGUN_TO_EMAIL'] = $contactEmail;
}
if (($mailConfig['MAILGUN_FROM_NAME'] ?? '') === '') {
    $mailConfig['MAILGUN_FROM_NAME'] = 'Visitfy';
}

/* ── Server-side form handling ─────────────────────────── */
$formSent  = false;
$formError = '';

if ($isPost) {
    $guard = visitfy_formguard_check('kontakt', (string)($_POST['ft'] ?? ''));
    /* Honeypot ausgefüllt oder schneller als ein Mensch: still annehmen, nichts senden */
    if (!empty($_POST['hp_website']) || $guard === 'too_fast') {
        $formSent = true;
    } elseif ($guard !== 'ok') {
        $formError = 'Die Seite war zu lange geöffnet. Bitte laden Sie sie neu und senden Sie die Anfrage noch einmal ab.';
    } elseif (visitfy_turnstile_is_enabled() && !visitfy_turnstile_verify(
        (string)($_POST['cf-turnstile-response'] ?? ''),
        (string)($_SERVER['REMOTE_ADDR'] ?? '')
    )) {
        $formError = 'Bitte bestätigen Sie, dass Sie kein Roboter sind.';
    } else {
        /* Pflicht: Name, E-Mail, Datenschutz. Alles andere ist freiwillig. */
        $name     = trim(strip_tags($_POST['name']     ?? ''));
        $firma    = trim(strip_tags($_POST['firma']    ?? ''));
        $email    = trim(strip_tags($_POST['email']    ?? ''));
        $telefon  = trim(strip_tags($_POST['telefon']  ?? ''));
        $branche  = trim(strip_tags($_POST['branche']  ?? ''));
        $nachricht= trim(strip_tags($_POST['nachricht']?? ''));
        $dsgvo    = !empty($_POST['dsgvo']);

        $allowedBranchen = ['gastronomie','hotel','immobilien','einzelhandel','praxis','fitness','sonstiges',''];

        if ($name === '' || mb_strlen($name) > 120) {
            $formError = 'Bitte geben Sie Ihren Namen an.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 200 || preg_match('/[\r\n]/', $email)) {
            $formError = 'Bitte geben Sie eine gültige E-Mail-Adresse an.';
        } elseif (mb_strlen($firma) > 160 || mb_strlen($telefon) > 40) {
            $formError = 'Firma oder Telefonnummer ist zu lang.';
        } elseif (mb_strlen($nachricht) > 3000) {
            $formError = 'Ihre Nachricht ist zu lang (max. 3.000 Zeichen).';
        } elseif (!$dsgvo) {
            $formError = 'Bitte bestätigen Sie die Datenschutzhinweise.';
        } elseif (!in_array($branche, $allowedBranchen, true)) {
            $formError = 'Ungültige Branchenauswahl.';
        } elseif (visitfy_formguard_is_spam($nachricht, [$name, $firma, $telefon])) {
            $formSent = true; /* typischer Link-Spam: still annehmen */
        } elseif (!visitfy_formguard_rate('kontakt')) {
            $formError = 'Sie haben uns gerade schon geschrieben, wir melden uns. Eilt es? Rufen Sie an: +49 1520 6955260.';
        } elseif (!visitfy_mail_is_configured($mailConfig)) {
            $formError = 'Das Kontaktformular ist im Moment noch nicht vollständig eingerichtet. Bitte schreiben Sie uns direkt an ' . $contactEmail . '.';
        } else {
            /* Strip CRLF from all user fields to prevent email header/body injection */
            $safeSubjectName = str_replace(["\r", "\n"], '', $name);
            $safeName        = str_replace(["\r", "\n"], '', $name);
            $safeFirma       = str_replace(["\r", "\n"], '', $firma);
            $safeEmail       = str_replace(["\r", "\n"], '', $email);
            $safeTelefon     = str_replace(["\r", "\n"], '', $telefon);
            $safeBranche     = str_replace(["\r", "\n"], '', $branche);
            $subject = '[Visitfy] Neue Anfrage von ' . $safeSubjectName;
            $body = "Name: $safeName\n"
                . "Firma: $safeFirma\n"
                . "E-Mail: $safeEmail\n"
                . "Telefon: $safeTelefon\n"
                . "Branche: $safeBranche\n\n"
                . "Nachricht:\n" . ($nachricht !== '' ? $nachricht : '—') . "\n";

            $escapedMessage = $nachricht !== '' ? nl2br(htmlspecialchars($nachricht, ENT_QUOTES, 'UTF-8')) : '—';

            /* ── Admin notification email ── */
            $row = static function (string $label, string $value): string {
                return '<tr>'
                    . '<td style="padding:10px 16px 10px 0;font-size:13px;font-weight:700;letter-spacing:0.06em;'
                    .   'text-transform:uppercase;color:rgba(255,255,255,0.4);white-space:nowrap;vertical-align:top;">'
                    . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</td>'
                    . '<td style="padding:10px 0;font-size:15px;color:#ffffff;vertical-align:top;">'
                    . $value . '</td>'
                    . '</tr>';
            };
            $adminInner =
                '<p style="margin:0 0 6px;font-size:11px;font-weight:700;letter-spacing:0.15em;'
                .   'text-transform:uppercase;color:rgba(255,255,255,0.4);">Neue Anfrage</p>'
                . '<h1 style="margin:0 0 32px;font-size:24px;font-weight:700;color:#ffffff;line-height:1.3;">'
                . htmlspecialchars($safeName, ENT_QUOTES, 'UTF-8') . ' hat eine Anfrage gesendet.</h1>'
                . '<table cellpadding="0" cellspacing="0" role="presentation" width="100%"'
                .   ' style="border-collapse:collapse;border-top:1px solid rgba(255,255,255,0.08);">'
                . $row('Name',    htmlspecialchars($safeName, ENT_QUOTES, 'UTF-8'))
                . $row('Firma',   htmlspecialchars($safeFirma !== '' ? $safeFirma : '—', ENT_QUOTES, 'UTF-8'))
                . $row('E-Mail',  '<a href="mailto:' . htmlspecialchars($safeEmail, ENT_QUOTES, 'UTF-8') . '"'
                    . ' style="color:#ffffff;">' . htmlspecialchars($safeEmail, ENT_QUOTES, 'UTF-8') . '</a>')
                . $row('Telefon', htmlspecialchars($safeTelefon !== '' ? $safeTelefon : '—', ENT_QUOTES, 'UTF-8'))
                . $row('Branche', htmlspecialchars($safeBranche !== '' ? $safeBranche : '—', ENT_QUOTES, 'UTF-8'))
                . '</table>'
                . '<table width="100%" cellpadding="0" cellspacing="0" role="presentation">'
                . '<tr><td style="height:1px;background-color:rgba(255,255,255,0.08);padding:0;font-size:0;line-height:0;">&nbsp;</td></tr>'
                . '</table>'
                . '<p style="margin:24px 0 8px;font-size:11px;font-weight:700;letter-spacing:0.15em;'
                .   'text-transform:uppercase;color:rgba(255,255,255,0.4);">Nachricht</p>'
                . '<p style="margin:0;font-size:15px;color:rgba(255,255,255,0.85);line-height:1.7;">'
                . $escapedMessage . '</p>'
                . '<p style="margin:32px 0 0;">'
                . '<a href="mailto:' . htmlspecialchars($safeEmail, ENT_QUOTES, 'UTF-8') . '"'
                .   ' style="display:inline-block;padding:12px 28px;background-color:#ffffff;color:#000000;'
                .   'font-size:14px;font-weight:700;text-decoration:none;border-radius:10px;">Antworten</a>'
                . '</p>';

            $adminFooter = '<p style="margin:0;font-size:12px;color:rgba(255,255,255,0.28);line-height:1.6;">'
                . 'Visitfy Admin &middot; Diese E-Mail wurde automatisch generiert.</p>';

            $adminHtml = visitfy_email_wrap($adminInner, $adminFooter);

            $adminPayload = [
                'from' => visitfy_format_from_header((string)$mailConfig['MAILGUN_FROM_NAME'], (string)$mailConfig['MAILGUN_FROM_EMAIL']),
                'to' => (string)$mailConfig['MAILGUN_TO_EMAIL'],
                'subject' => $subject,
                'text' => $body,
                'html' => $adminHtml,
                'h:Reply-To' => $safeEmail,
            ];

            $sendResult = visitfy_send_contact_mail($mailConfig, $adminPayload);

            if (!$sendResult['ok']) {
                error_log('Visitfy contact mail failed: ' . $sendResult['error']);
                $formError = 'Ihre Anfrage konnte gerade nicht gesendet werden. Bitte versuchen Sie es erneut oder schreiben Sie direkt an ' . $contactEmail . '.';
            } else {
                $safeName_html = htmlspecialchars($safeName, ENT_QUOTES, 'UTF-8');
                $confirmInner =
                    '<p style="margin:0 0 6px;font-size:11px;font-weight:700;letter-spacing:0.15em;'
                    .   'text-transform:uppercase;color:rgba(255,255,255,0.4);">Bestätigung</p>'
                    . '<h1 style="margin:0 0 28px;font-size:24px;font-weight:700;color:#ffffff;line-height:1.3;">'
                    . 'Ihre Anfrage ist eingegangen.</h1>'
                    . '<p style="margin:0 0 16px;font-size:16px;color:rgba(255,255,255,0.75);line-height:1.7;">'
                    . 'Hallo ' . $safeName_html . ',</p>'
                    . '<p style="margin:0 0 16px;font-size:16px;color:rgba(255,255,255,0.75);line-height:1.7;">'
                    . 'vielen Dank für Ihre Anfrage! Wir haben Ihre Nachricht erhalten und melden uns '
                    . '<strong style="color:#ffffff;">in Kürze</strong> bei Ihnen.</p>'
                    . '<p style="margin:0 0 36px;font-size:16px;color:rgba(255,255,255,0.75);line-height:1.7;">'
                    . 'In der Regel antworten wir innerhalb von <strong style="color:#ffffff;">24 Stunden</strong> '
                    . 'an Werktagen.</p>'
                    . '<table width="100%" cellpadding="0" cellspacing="0" role="presentation">'
                    . '<tr><td style="height:1px;background-color:rgba(255,255,255,0.08);font-size:0;line-height:0;">&nbsp;</td></tr>'
                    . '</table>'
                    . '<p style="margin:28px 0 4px;font-size:15px;color:rgba(255,255,255,0.5);">Viele Grüße</p>'
                    . '<p style="margin:0;font-size:16px;font-weight:700;color:#ffffff;">Das Visitfy Team</p>';

                $confirmFooter =
                    '<p style="margin:0;font-size:12px;color:rgba(255,255,255,0.28);line-height:1.6;">'
                    . 'Visitfy &middot; Flensburg, Deutschland &middot; '
                    . '<a href="mailto:' . htmlspecialchars($contactEmail, ENT_QUOTES, 'UTF-8') . '"'
                    .   ' style="color:rgba(255,255,255,0.4);text-decoration:none;">'
                    . htmlspecialchars($contactEmail, ENT_QUOTES, 'UTF-8') . '</a></p>'
                    . '<p style="margin:6px 0 0;font-size:11px;color:rgba(255,255,255,0.18);">'
                    . 'Sie erhalten diese E-Mail, weil Sie das Kontaktformular auf visitfy.de ausgefüllt haben.</p>';

                $confirmHtml = visitfy_email_wrap($confirmInner, $confirmFooter);

                $confirmationPayload = [
                    'from' => visitfy_format_from_header((string)$mailConfig['MAILGUN_FROM_NAME'], (string)$mailConfig['MAILGUN_FROM_EMAIL']),
                    'to' => $safeEmail,
                    'subject' => 'Ihre Anfrage bei Visitfy ist eingegangen',
                    'text' => "Hallo $safeName,\n\nvielen Dank für Ihre Anfrage bei Visitfy! Wir haben Ihre Nachricht erhalten und melden uns in Kürze bei Ihnen.\n\nIn der Regel antworten wir innerhalb von 24 Stunden an Werktagen.\n\nViele Grüße\nDas Visitfy Team",
                    'html' => $confirmHtml,
                    'h:Reply-To' => (string)$mailConfig['MAILGUN_TO_EMAIL'],
                ];

                $confirmationResult = visitfy_send_contact_mail($mailConfig, $confirmationPayload);
                if (!$confirmationResult['ok']) {
                    error_log('Visitfy confirmation mail failed: ' . $confirmationResult['error']);
                }

                /* Save inquiry to JSON if user has given cookie consent */
                if (($_COOKIE['visitfy_consent'] ?? '') === '1') {
                    $inquiriesPath = __DIR__ . '/../assets/data/inquiries.json';
                    $inquiries = visitfy_load_json($inquiriesPath, []);
                    $maxId = 0;
                    foreach ($inquiries as $inq) { if (isset($inq['id']) && (int)$inq['id'] > $maxId) $maxId = (int)$inq['id']; }
                    $inquiries[] = [
                        'id'        => $maxId + 1,
                        'timestamp' => date('c'),
                        'date'      => date('d.m.Y H:i'),
                        'name'      => $safeName,
                        'firma'     => $safeFirma,
                        'email'     => $safeEmail,
                        'telefon'   => $safeTelefon,
                        'branche'   => $safeBranche,
                        'nachricht' => $nachricht,
                        'source'    => 'kontakt',
                    ];
                    $encoded = json_encode($inquiries, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
                    if (is_string($encoded)) {
                        file_put_contents($inquiriesPath, $encoded . PHP_EOL, LOCK_EX);
                    }
                }

                $formSent = true;
                visitfy_formguard_rate('kontakt', true);

                /* Statistik: erfolgreiche Anfrage zählen (cookielos, partials/stats.php) */
                require_once __DIR__ . '/../partials/stats.php';
                visitfy_stats_event('lead_kontakt');
            }
        }
    }
}

/* Mit JavaScript: JSON statt Seite */
if ($wantsJson) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($formSent ? ['ok' => true] : ['ok' => false, 'error' => $formError !== '' ? $formError : 'Ungültige Anfrage.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($isPost) {
    header('Cache-Control: no-store');
}

$old = static fn(string $key): string => $formSent ? '' : vf_e((string)($_POST[$key] ?? ''));
$branchen = [
    'gastronomie'  => 'Gastronomie',
    'hotel'        => 'Hotel und Wellness',
    'immobilien'   => 'Immobilien',
    'einzelhandel' => 'Einzelhandel und Showroom',
    'praxis'       => 'Praxis und Medizin',
    'fitness'      => 'Fitness und Sport',
    'sonstiges'    => 'Sonstiges',
];
$selBranche = $formSent ? '' : (string)($_POST['branche'] ?? '');
$navCurrent = 'kontakt';
$navCta = ['Angebot anfragen', '#anfrage'];

require __DIR__ . '/../partials/head.php';
require __DIR__ . '/../partials/header.php';
?>
<main id="main-content">

<section class="contact contact--page" id="anfrage" aria-labelledby="k-h">
  <div>
    <p class="phead__k">Kontakt</p>
    <h1 class="h2" id="k-h">Angebot anfragen.</h1>
    <p class="contact__sub">Kostenlos und unverbindlich. Antwort in unter 24&nbsp;Stunden.</p>
    <p class="contact__direct"><a href="tel:+4915206955260">+49 1520 6955260</a><a href="mailto:<?= vf_e($contactEmail) ?>"><?= vf_e($contactEmail) ?></a></p>
  </div>
  <form class="form" action="<?= vf_e(visitfy_page_url('kontakt')) ?>" method="post" data-ajax data-ok="Danke! Ihre Anfrage ist da. Wir melden uns in unter 24 Stunden." novalidate>
    <div class="hp" aria-hidden="true"><label for="hp_website">Website</label><input type="text" id="hp_website" name="hp_website" tabindex="-1" autocomplete="off"></div>
    <input type="hidden" name="ft" value="<?= vf_e(visitfy_formguard_token('kontakt')) ?>">
    <label class="field"><span>Name</span><input name="name" autocomplete="name" maxlength="120" required value="<?= $old('name') ?>"></label>
    <label class="field"><span>E-Mail</span><input type="email" name="email" autocomplete="email" maxlength="200" required value="<?= $old('email') ?>"></label>
    <label class="field"><span>Firma <em>optional</em></span><input name="firma" autocomplete="organization" maxlength="160" value="<?= $old('firma') ?>"></label>
    <label class="field"><span>Telefon <em>optional</em></span><input type="tel" name="telefon" autocomplete="tel" maxlength="40" value="<?= $old('telefon') ?>"></label>
    <label class="field field--wide"><span>Branche <em>optional</em></span><select name="branche"><option value="">Bitte wählen</option><?php foreach ($branchen as $val => $label): ?><option value="<?= vf_e($val) ?>"<?= $selBranche === $val ? ' selected' : '' ?>><?= vf_e($label) ?></option><?php endforeach; ?></select></label>
    <label class="field field--wide"><span>Was möchten Sie zeigen? <em>optional</em></span><textarea name="nachricht" rows="3" maxlength="3000"><?= $old('nachricht') ?></textarea></label>
    <label class="check"><input type="checkbox" name="dsgvo" value="1" required<?= !$formSent && !empty($_POST['dsgvo']) ? ' checked' : '' ?>><span>Ich habe die <a href="<?= vf_e(visitfy_page_url('datenschutz')) ?>">Datenschutzhinweise</a> gelesen und bin mit der Verarbeitung meiner Angaben zur Bearbeitung der Anfrage einverstanden.</span></label>
    <?= visitfy_turnstile_widget() ?>
    <button class="btn" type="submit">Angebot anfragen</button>
<?php if ($formSent): ?>
    <p class="form__msg is-ok" role="status">Danke! Ihre Anfrage ist da. Wir melden uns in unter 24 Stunden.</p>
<?php elseif ($formError !== ''): ?>
    <p class="form__msg is-err" role="status"><?= vf_e($formError) ?></p>
<?php else: ?>
    <p class="form__msg" role="status" hidden></p>
<?php endif; ?>
  </form>
</section>

</main>

<?php require __DIR__ . '/../partials/footer.php'; ?>
