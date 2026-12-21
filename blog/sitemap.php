<?php
// Sitemap of the blog: the list page, topic pages and every published article.
require dirname(__DIR__) . '/app/bootstrap.php';
$base = rtrim((string)cfg('base_url', 'https://pitstopsessions.com'), '/');
header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');
$x = fn($s) => htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
$last = q("SELECT MAX(updated_at) FROM blog_posts WHERE status = 'published'")->fetchColumn();
echo '<url><loc>' . $base . '/blog/</loc>' . ($last ? '<lastmod>' . substr($last, 0, 10) . '</lastmod>' : '') . '</url>';
foreach (blog_categories() as $c) echo '<url><loc>' . $x($base . '/blog/?topic=' . rawurlencode($c['slug'])) . '</loc></url>';
foreach (q("SELECT slug, updated_at FROM blog_posts WHERE status = 'published' AND published_at <= ? ORDER BY published_at DESC", [now()])->fetchAll() as $p) {
    echo '<url><loc>' . $x($base . post_url($p)) . '</loc><lastmod>' . substr($p['updated_at'], 0, 10) . '</lastmod></url>';
}
echo '</urlset>';
