<?php
// French version of the homepage at /fr/, for search engines and shared links.
// It serves the same index.html, with the French language and French metadata
// set on the server, so there is a single page to maintain.
declare(strict_types=1);

$html = @file_get_contents(dirname(__DIR__) . '/index.html');
if ($html === false) {
    http_response_code(500);
    exit;
}

$swap = [
    '<html lang="en">' => '<html lang="fr">',
    '<title>Pit Stop Sessions | One-hour coaching sessions in Kuala Lumpur and online</title>'
        => '<title>Pit Stop Sessions | Séances de coaching d’une heure à Kuala Lumpur et en ligne</title>',
    '<meta name="description" content="Short, no-commitment coaching sessions in Kuala Lumpur and online, in English or French. One hour, one topic, you leave with one concrete step. Open group sessions or a session built for you.">'
        => '<meta name="description" content="Des séances de coaching courtes et sans engagement, à Kuala Lumpur et en ligne, en français ou en anglais. Une heure, un sujet, tu repars avec un pas concret. Sessions ouvertes en groupe ou séance construite pour toi.">',
    '<link rel="canonical" href="https://pitstopsessions.com/">'
        => '<link rel="canonical" href="https://pitstopsessions.com/fr/">',
    '<meta property="og:url" content="https://pitstopsessions.com/">'
        => '<meta property="og:url" content="https://pitstopsessions.com/fr/">',
    '<meta property="og:title" content="Pit Stop Sessions: one hour, one topic, one step">'
        => '<meta property="og:title" content="Pit Stop Sessions : une heure, un sujet, un pas">',
    '<meta property="og:description" content="Short, no-commitment coaching sessions in Kuala Lumpur and online, in English or French. Pull in, sort out one thing, leave lighter.">'
        => '<meta property="og:description" content="Des séances de coaching courtes et sans engagement, à Kuala Lumpur et en ligne, en français ou en anglais. Tu t’arrêtes, tu règles une chose, tu repars plus léger.">',
    '<meta property="og:image" content="https://pitstopsessions.com/assets/og/pitstop-en.png">'
        => '<meta property="og:image" content="https://pitstopsessions.com/assets/og/pitstop-fr.png">',
    '<meta property="og:image:alt" content="Pit Stop Sessions: a pit board over a Kuala Lumpur street reading Pit stop, 60 minutes">'
        => '<meta property="og:image:alt" content="Pit Stop Sessions : un panneau de stand au-dessus d’une rue de Kuala Lumpur, Pit stop, 60 minutes">',
    '<meta property="og:locale" content="en_GB">' => '<meta property="og:locale" content="fr_FR">',
    '<meta property="og:locale:alternate" content="fr_FR">' => '<meta property="og:locale:alternate" content="en_GB">',
    '<meta name="twitter:title" content="Pit Stop Sessions: one hour, one topic, one step">'
        => '<meta name="twitter:title" content="Pit Stop Sessions : une heure, un sujet, un pas">',
    '<meta name="twitter:description" content="Short, no-commitment coaching sessions in Kuala Lumpur and online, in English or French.">'
        => '<meta name="twitter:description" content="Des séances de coaching courtes et sans engagement, à Kuala Lumpur et en ligne, en français ou en anglais.">',
    '<meta name="twitter:image" content="https://pitstopsessions.com/assets/og/pitstop-en.png">'
        => '<meta name="twitter:image" content="https://pitstopsessions.com/assets/og/pitstop-fr.png">',
];
foreach ($swap as $from => $to) {
    $html = str_replace($from, $to, $html);
}

// French FAQ structured data (fr/faq-ld.html) replaces the English block.
$faqFr = @file_get_contents(__DIR__ . '/faq-ld.html');
if ($faqFr !== false) {
    $html = preg_replace('~<script type="application/ld\+json" id="faq-ld">.*?</script>\n?~s', addcslashes($faqFr, '\\$'), $html, 1);
}

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
header('Content-Language: fr');
echo $html;
