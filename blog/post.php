<?php
require dirname(__DIR__) . '/app/bootstrap.php';
$slug = (string)($_GET['slug'] ?? '');
unset($_GET['slug']); // keeps the language links clean: /blog/my-post?lang=fr
$p = preg_match('/^[a-z0-9-]{1,120}$/', $slug) ? q('SELECT * FROM blog_posts WHERE slug = ?', [$slug])->fetch() : null;
$u = current_user();
$isAdmin = $u && $u['role'] === 'admin';
$live = $p && $p['status'] === 'published' && $p['published_at'] <= now();
if (!$p || (!$live && !$isAdmin)) {
    http_response_code(404);
    $fr = lang() === 'fr';
    blog_page($fr ? 'Article introuvable' : 'Article not found', '<div class="bempty"><h1>' . ($fr ? 'Article introuvable' : 'Article not found') . '</h1><p><a class="btn" href="/blog/">' . ($fr ? 'Tous les articles' : 'All articles') . '</a></p></div>', ['noindex' => true]);
    exit;
}
$l = lang();
$fr = $l === 'fr';
$cats = array_column(blog_categories(), null, 'id');
$c = $cats[$p['category_id']] ?? null;
$tr = $p['translation_id'] ? q("SELECT slug, lang, title FROM blog_posts WHERE id = ? AND status = 'published' AND published_at <= ?", [$p['translation_id'], now()])->fetch() : null;
$base = rtrim((string)cfg('base_url', 'https://pitstopsessions.com'), '/');

$alt = '';
if ($tr) {
    $alt = '<link rel="alternate" hreflang="' . h($p['lang']) . '" href="' . h($base . post_url($p)) . '"><link rel="alternate" hreflang="' . h($tr['lang']) . '" href="' . h($base . post_url($tr)) . '">';
}
$ld = [
    '@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $p['title'], 'description' => blog_excerpt($p),
    'inLanguage' => $p['lang'], 'datePublished' => gmdate('c', strtotime(($p['published_at'] ?: $p['updated_at']) . ' UTC')),
    'dateModified' => gmdate('c', strtotime($p['updated_at'] . ' UTC')), 'mainEntityOfPage' => $base . post_url($p),
    'publisher' => ['@type' => 'Organization', 'name' => 'Pit Stop Sessions', 'logo' => ['@type' => 'ImageObject', 'url' => $base . '/assets/icons/icon-512.png']],
    'author' => ['@type' => 'Organization', 'name' => 'Pit Stop Sessions', 'url' => $base . '/'],
];
if ($p['cover']) $ld['image'] = $base . $p['cover'];
if ($c) $ld['articleSection'] = cat_name($c, $p['lang']);

$related = $c ? q("SELECT * FROM blog_posts WHERE status = 'published' AND published_at <= ? AND category_id = ? AND id <> ? AND lang = ? ORDER BY published_at DESC LIMIT 3",
    [now(), $c['id'], $p['id'], $p['lang']])->fetchAll() : [];
$rel = '';
foreach ($related as $r) {
    $rel .= '<a class="rel" href="' . h(post_url($r)) . '">' . ($r['cover'] ? '<img src="' . h($r['cover']) . '" alt="" loading="lazy">' : '') . '<b>' . h($r['title']) . '</b><span>' . h(blog_date($r['published_at'])) . '</span></a>';
}

$body = (!$live ? '<p class="draftnote">' . ($fr ? 'Aperçu : cet article n’est pas publié. Toi seul le vois.' : 'Preview: this article is not published. Only you can see it.') . ' <a href="/admin/blog/edit.php?id=' . (int)$p['id'] . '">' . h(t('edit')) . '</a></p>' : '')
    . '<article class="post" lang="' . h($p['lang']) . '"><header>'
    . '<p class="crumbs"><a href="/blog/">Blog</a>' . ($c ? ' / <a href="/blog/?topic=' . h(rawurlencode($c['slug'])) . '">' . h(cat_name($c)) . '</a>' : '') . '</p>'
    . '<h1>' . h($p['title']) . '</h1>'
    . '<p class="meta">' . h(blog_date($p['published_at'] ?: $p['updated_at'])) . ' · ' . reading_minutes($p['body']) . ' min'
    . ($tr ? ' · <a href="' . h(post_url($tr)) . '" hreflang="' . h($tr['lang']) . '">' . ($tr['lang'] === 'fr' ? 'Lire en français' : 'Read in English') . '</a>' : '')
    . ($isAdmin ? ' · <a href="/admin/blog/edit.php?id=' . (int)$p['id'] . '">' . h(t('edit')) . '</a>' : '') . '</p></header>'
    . ($p['cover'] ? '<figure class="pcover"><img src="' . h($p['cover']) . '" alt=""></figure>' : '')
    . '<div class="prose">' . $p['body'] . '</div></article>'
    . '<aside class="pcta"><h2>' . ($fr ? 'Envie d’en parler pour de vrai ?' : 'Want to work on this for real?') . '</h2>'
    . '<p>' . ($fr ? 'Une heure, un sujet, tu repars avec un pas concret.' : 'One hour, one topic, you leave with one concrete step.') . '</p>'
    . '<p class="row"><a class="btn" href="' . home_url() . '#sessions">' . ($fr ? 'Voir les sessions ouvertes' : 'See open sessions') . '</a>'
    . '<a class="btn ghost" href="' . home_url() . '#custom">' . ($fr ? 'Demander ta session' : 'Ask for your own session') . '</a></p></aside>'
    . ($rel ? '<section class="related"><h2>' . ($fr ? 'Dans le même thème' : 'More on this topic') . '</h2><div class="rels">' . $rel . '</div></section>' : '');

blog_page($p['title'], $body, [
    'canonical' => post_url($p), 'description' => blog_excerpt($p, 160), 'image' => $p['cover'] ?: null, 'article' => true,
    'alternates' => $alt, 'noindex' => !$live,
    'head' => '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>',
]);
