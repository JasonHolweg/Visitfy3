<?php
/**
 * Visitfy3 – partials/ui.php
 * Bausteine des Designs 2026 („v4“): Escaping, schnelle Bilder (AVIF + WebP in mehreren Breiten,
 * winzige Vorschau als Hintergrund), 3D-Geräte (aus jasonholweg.de portiert), Logo, Pixelkarte.
 */
require_once __DIR__ . '/cms.php';

if (!function_exists('vf_e')) {

    function vf_e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    function vf_eur(float $value): string
    {
        return number_format((float)round($value), 0, ',', '.');
    }

    /** Pfad mit Cache-Buster (Cloudflare cacht statische Dateien lange). */
    function vf_asset(string $path): string
    {
        $path = ltrim($path, '/');
        $file = dirname(__DIR__) . '/' . $path;
        return visitfy_site_root() . $path . (is_file($file) ? '?v=' . filemtime($file) : '');
    }

    /** SVG aus partials/svg (Logo, Bildmarke), direkt ins HTML. */
    function vf_svg(string $name): string
    {
        static $cache = [];
        if (!isset($cache[$name])) {
            $cache[$name] = trim((string)@file_get_contents(__DIR__ . '/svg/' . basename($name) . '.svg'));
        }
        return $cache[$name];
    }

    /** Winzige Vorschau (24 px, base64) aus assets/img/v4/lqip.json – erscheint sofort, bis das Bild da ist. */
    function vf_lqip(string $name): string
    {
        static $map = null;
        if ($map === null) {
            $map = visitfy_load_json(dirname(__DIR__) . '/assets/img/v4/lqip.json', []);
        }
        return (string)($map[$name] ?? '');
    }

    /**
     * Teamfoto aus dem Admin (team.kristian_photo), klein als Porträt. Die optimierte Fassung
     * assets/img/v4/kristian-portrait-* (Kopf und Schultern) gilt nur für genau das Foto, aus dem sie erzeugt wurde (Pfad + Dateigröße). Lädt jemand im Admin
     * ein neues Foto hoch, wird automatisch das Original gezeigt, nie ein veraltetes Bild.
     */
    function vf_team_pic(array $content, array $opt = []): string
    {
        $photo = (string)visitfy_get($content, 'team.kristian_photo', 'assets/img/team/kristian.png');
        $name = (string)visitfy_get($content, 'team.kristian_name', 'Kristian Meister');
        $file = dirname(__DIR__) . '/' . ltrim($photo, '/');
        $same = $photo === 'assets/img/team/kristian.png' && is_file($file) && filesize($file) === 1314739;
        if ($photo === '' || (!$same && !is_file($file))) {
            return '';
        }
        if ($same && vf_has_img('kristian-portrait', 560)) {
            return vf_pic('kristian-portrait', [320, 560], $opt + ['alt' => $name . ' von Visitfy mit 3D-Kamera', 'w' => 560, 'h' => 700, 'lqip' => true]);
        }
        return '<img src="' . vf_e(visitfy_site_root() . ltrim($photo, '/')) . '" alt="' . vf_e($opt['alt'] ?? $name) . '"'
            . (isset($opt['class']) ? ' class="' . vf_e($opt['class']) . '"' : '')
            . ' loading="' . vf_e($opt['loading'] ?? 'lazy') . '" decoding="async">';
    }

    /**
     * Anzahl Rundgänge aus Admin › KPI: der Eintrag mit „Rundg…“ im Text und einer reinen Zahl
     * (Zusatz leer oder „+“). Der Lieferzeit-Eintrag („5 Tage … bis Ihr Rundgang online ist“) zählt nicht.
     * {rundgaenge} aus dem CRM wird über visitfy_fill() ersetzt. Rückgabe [Zahl, plus] oder null.
     */
    function vf_tours_count(array $content): ?array
    {
        foreach ((array)visitfy_get($content, 'kpi.items', []) as $kpi) {
            if (!is_array($kpi) || stripos((string)($kpi['label'] ?? ''), 'rundg') === false) continue;
            $suffix = trim((string)($kpi['suffix'] ?? ''));
            if ($suffix !== '' && $suffix !== '+') continue;
            $n = trim(function_exists('visitfy_fill') ? visitfy_fill((string)($kpi['target'] ?? ''), false) : (string)($kpi['target'] ?? ''));
            if (ctype_digit($n) && (int)$n > 0) {
                return [(int)$n, $suffix === '+'];
            }
        }
        return null;
    }

    /** Fünf Sterne (Kundenbewertung), einfarbig in currentColor. */
    function vf_stars(): string
    {
        $star = '<path d="M12 1.8l3.1 6.4 7 1-5.1 4.9 1.2 7L12 17.8l-6.2 3.3 1.2-7-5.1-4.9 7-1z"/>';
        $out = '';
        for ($k = 0; $k < 5; $k++) {
            $out .= '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $star . '</svg>';
        }
        return $out;
    }

    function vf_has_img(string $name, int $width): bool
    {
        return is_file(dirname(__DIR__) . '/assets/img/v4/' . $name . '-' . $width . '.webp');
    }

    /**
     * Bild als <picture>: AVIF (klein) und WebP (Rückfall), je in mehreren Breiten.
     * $name relativ zu assets/img/v4, ohne Breite und Endung, z. B. 'tour-1VKyHfuxX8J'.
     * Optionen: alt, class, sizes, w, h, loading (lazy|eager), prio (high|low), lqip (bool), style.
     */
    function vf_pic(string $name, array $widths, array $opt = []): string
    {
        sort($widths);
        $largest = end($widths);
        $file = dirname(__DIR__) . '/assets/img/v4/' . $name . '-' . $largest . '.webp';
        $ver = is_file($file) ? '?v=' . filemtime($file) : '';
        $base = visitfy_site_root() . 'assets/img/v4/' . $name;
        $set = static function (string $ext) use ($base, $widths, $ver): string {
            return implode(', ', array_map(static fn(int $w): string => $base . '-' . $w . '.' . $ext . $ver . ' ' . $w . 'w', $widths));
        };
        $sizes = (string)($opt['sizes'] ?? '100vw');
        $fallback = $widths[(int)floor((count($widths) - 1) / 2)];
        $style = (string)($opt['style'] ?? '');
        if (!empty($opt['lqip']) && ($lq = vf_lqip($name)) !== '') {
            $style = trim($style . ';background:#141414 url(' . $lq . ') center/cover no-repeat', ';');
        }
        $attr = ' alt="' . vf_e($opt['alt'] ?? '') . '"';
        foreach (['class' => 'class', 'w' => 'width', 'h' => 'height'] as $key => $html) {
            if (isset($opt[$key]) && $opt[$key] !== '') {
                $attr .= ' ' . $html . '="' . vf_e($opt[$key]) . '"';
            }
        }
        $attr .= ' loading="' . (($opt['loading'] ?? 'lazy') === 'eager' ? 'eager' : 'lazy') . '" decoding="async"';
        if (!empty($opt['prio'])) {
            $attr .= ' fetchpriority="' . vf_e($opt['prio']) . '"';
        }
        if ($style !== '') {
            $attr .= ' style="' . vf_e($style) . '"';
        }
        return '<picture><source type="image/avif" srcset="' . vf_e($set('avif')) . '" sizes="' . vf_e($sizes) . '">'
            . '<img src="' . vf_e($base . '-' . $fallback . '.webp' . $ver) . '" srcset="' . vf_e($set('webp')) . '" sizes="' . vf_e($sizes) . '"' . $attr . ' draggable="false"></picture>';
    }

    /** <link rel=preload> für das wichtigste Bild (AVIF in allen Breiten). */
    function vf_preload(string $name, array $widths, string $sizes): string
    {
        sort($widths);
        $file = dirname(__DIR__) . '/assets/img/v4/' . $name . '-' . end($widths) . '.webp';
        $ver = is_file($file) ? '?v=' . filemtime($file) : '';
        $base = visitfy_site_root() . 'assets/img/v4/' . $name;
        $set = implode(', ', array_map(static fn(int $w): string => $base . '-' . $w . '.avif' . $ver . ' ' . $w . 'w', $widths));
        return '<link rel="preload" as="image" type="image/avif" imagesrcset="' . vf_e($set) . '" imagesizes="' . vf_e($sizes) . '" fetchpriority="high">';
    }

    /**
     * 3D-Gerät wie pf_geraet() in jasonholweg.de: Gehäuse aus Ebenen, Display mit Bild oder echtem HTML.
     * $typ: phone | tablet | laptop | browser; $ar: Seitenverhältnis des Displays, z. B. '16 / 10'.
     */
    function vf_device(string $typ, string $screen, string $ar, string $ton = 'silber', string $url = ''): string
    {
        $layers = ['phone' => 7, 'tablet' => 5, 'laptop' => 3, 'browser' => 3][$typ] ?? 3;
        $shell = '<div class="device__shell" aria-hidden="true">';
        for ($i = 1; $i <= $layers; $i++) {
            $shell .= '<i style="--i:' . $i . '"></i>';
        }
        $shell .= '</div>';
        $scr = '<div class="device__screen">' . $screen . '<i class="device__glare" aria-hidden="true"></i></div>';
        switch ($typ) {
            case 'laptop':
                $body = '<div class="device__lid">' . $shell . '<div class="device__frame">' . $scr . '<i class="device__cam" aria-hidden="true"></i></div></div>'
                    . '<div class="device__base" aria-hidden="true"><div class="device__deck"><i class="device__keyboard"></i><i class="device__pad"></i></div><i class="device__lip"></i></div>';
                break;
            case 'browser':
                $body = $shell . '<div class="device__frame"><div class="device__bar" aria-hidden="true"><span class="device__dots"><i></i><i></i><i></i></span>'
                    . '<span class="device__url">' . vf_e($url) . '</span></div>' . $scr . '</div>';
                break;
            case 'tablet':
                $body = $shell . '<div class="device__frame">' . $scr . '</div>';
                break;
            default:
                $body = $shell . '<div class="device__frame">' . $scr . '<i class="device__island" aria-hidden="true"></i></div>'
                    . '<div class="device__keys" aria-hidden="true"><i></i><i></i><i></i><i></i></div>';
        }
        return '<div class="device device--' . vf_e($typ) . ' ton--' . vf_e($ton) . '" style="--ar:' . vf_e($ar) . '">' . $body . '</div>';
    }

    function vf_cube(): string
    {
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" aria-hidden="true">'
            . '<path d="M12 2.8 20 7.4v9.2L12 21.2 4 16.6V7.4z"/><path d="M4 7.4l8 4.6 8-4.6M12 12v9.2"/></svg>';
    }

    /** Pixelkarte: Raster aus germany-dots.php, Partner als helle Quadrate, freie Städte als offene. */
    function vf_dots_map(array $net): string
    {
        $dots = require __DIR__ . '/germany-dots.php';
        $on = '';
        foreach (array_values($net['active'] ?? []) as $i => $p) {
            $on .= sprintf('<rect x="%.1f" y="%.1f" width="10" height="10" style="--i:%d"/>', $p['x'] - 5, $p['y'] - 5, $i);
        }
        $open = '';
        foreach (array_values($net['open'] ?? []) as $i => $p) {
            $open .= sprintf('<rect x="%.1f" y="%.1f" width="9" height="9" style="--i:%d"/>', $p['x'] - 4.5, $p['y'] - 4.5, $i);
        }
        return '<defs><pattern id="px" x="5" y="5" width="10" height="10" patternUnits="userSpaceOnUse"><rect width="5" height="5" fill="currentColor"/></pattern></defs>'
            . '<path d="' . vf_e($dots['runs']) . '" fill="url(#px)" opacity=".3"/>'
            . '<g class="map__on">' . $on . '</g><g class="map__open">' . $open . '</g>';
    }

    /**
     * Die Partnerkarte mit Ortsnamen – dieselbe auf der Startseite und auf „Partner werden“.
     * Beschriftet wird nur eine Auswahl, damit sich nichts überlappt (r = Name rechts vom Punkt, l = links).
     */
    function vf_partner_map(array $net): string
    {
        $w = 560;
        $h = 760;
        $labelsOn = ['Flensburg' => 'r', 'Kiel' => 'r', 'Hamburg' => 'r', 'Hannover' => 'r', 'Osnabrück' => 'l', 'Berlin-Neukölln' => 'r', 'Hanau' => 'r'];
        $labelsOpen = ['München' => 'r', 'Nürnberg' => 'r', 'Regensburg' => 'r', 'Karlsruhe' => 'l', 'Freiburg' => 'l'];
        $label = static function (array $p, int $i, string $side, bool $open) use ($w, $h): string {
            $name = str_starts_with($p['name'], 'Berlin') ? 'Berlin' : $p['name'];
            return '<span class="pmap__l' . ($open ? ' pmap__l--open' : '') . ($side === 'l' ? ' pmap__l--left' : '') . '" style="left:'
                . round($p['x'] / $w * 100, 2) . '%;top:' . round($p['y'] / $h * 100, 2) . '%;--i:' . $i . '">' . vf_e($name) . '</span>';
        };
        $active = array_values($net['active'] ?? []);
        $open = array_values($net['open'] ?? []);
        $south = $active ? array_reduce($active, static fn($a, $b) => ($a === null || $b['y'] > $a['y']) && isset($labelsOn[$b['name']]) ? $b : $a) : null;
        $aria = 'Deutschlandkarte mit ' . (int)($net['stats']['partners'] ?? count($active)) . ' Visitfy-Partnern'
            . ($south ? ' von Flensburg bis ' . $south['name'] : '') . '. Freie Regionen unter anderem in ' . vf_list_de(array_column($open, 'name')) . '.';
        $out = '<div class="pmap" role="img" aria-label="' . vf_e($aria) . '"><svg class="map" viewBox="0 0 ' . $w . ' ' . $h . '" aria-hidden="true" focusable="false">' . vf_dots_map($net) . '</svg>';
        foreach ($active as $i => $p) {
            if (isset($labelsOn[$p['name']])) $out .= $label($p, $i, $labelsOn[$p['name']], false);
        }
        foreach ($open as $i => $p) {
            if (isset($labelsOpen[$p['name']])) $out .= $label($p, $i, $labelsOpen[$p['name']], true);
        }
        return $out . '</div>';
    }

    /** Matterport-Modell-ID aus einer Show-URL. */
    function vf_matterport_id(string $url): string
    {
        return preg_match('#[?&]m=([a-zA-Z0-9]+)#', $url, $m) ? $m[1] : '';
    }

    /** Erster Satz eines Textes (für Kundenstimmen: kurz statt Textwand). */
    function vf_first_sentence(string $text): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        return preg_match('/^(.+?[.!?])(\s|$)/u', $text, $m) ? $m[1] : $text;
    }

    /** Liste „A, B und C“. */
    function vf_list_de(array $items): string
    {
        $items = array_values($items);
        if (count($items) < 2) {
            return implode('', $items);
        }
        $last = array_pop($items);
        return implode(', ', $items) . ' und ' . $last;
    }
}
