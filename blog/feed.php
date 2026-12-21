<?php
// RSS feed of published articles, one per language: /blog/feed.php?lang=fr
require dirname(__DIR__) . '/app/bootstrap.php';
$l = ($_GET['lang'] ?? 'en') === 'fr' ? 'fr' : 'en';
$base = rtrim((string)cfg('base_url', 'https://pitstopsessions.com'), '/');
$posts = q("SELECT * FROM blog_posts WHERE status = 'published' AND published_at <= ? AND lang = ? ORDER BY published_at DESC LIMIT 30", [now(), $l])->fetchAll();
header('Content-Type: application/rss+xml; charset=utf-8');
header('Cache-Control: public, max-age=900');
$x = fn($s) => htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<rss version="2.0"><channel><title>Pit Stop Sessions · Blog</title><link>' . $base . '/blog/</link>'
    . '<description>' . $x($l === 'fr' ? 'Des idées courtes et concrètes pour souffler et avancer.' : 'Short, practical ideas to breathe and move forward.') . '</description><language>' . $l . '</language>';
foreach ($posts as $p) {
    echo '<item><title>' . $x($p['title']) . '</title><link>' . $base . post_url($p) . '</link><guid>' . $base . post_url($p) . '</guid>'
        . '<pubDate>' . gmdate(DATE_RSS, strtotime($p['published_at'] . ' UTC')) . '</pubDate><description>' . $x(blog_excerpt($p, 300)) . '</description></item>';
}
echo '</channel></rss>';
