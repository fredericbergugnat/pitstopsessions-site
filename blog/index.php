<?php
require dirname(__DIR__) . '/app/bootstrap.php';
$l = lang();
$fr = $l === 'fr';
$cats = blog_categories();
$bySlug = array_column($cats, null, 'slug');
$byId = array_column($cats, null, 'id');
$topic = (string)($_GET['topic'] ?? '');
$cat = $bySlug[$topic] ?? null;
$side = !$cat && in_array($_GET['side'] ?? '', BLOG_SIDES, true) ? $_GET['side'] : null;
$pg = max(1, (int)($_GET['page'] ?? 1));

// Posts in the visitor's language; if there are none at all in that language yet, show every post.
$haveLang = (int)q("SELECT COUNT(*) FROM blog_posts WHERE status = 'published' AND lang = ? AND published_at <= ?", [$l, now()])->fetchColumn() > 0;
$where = ["p.status = 'published'", 'p.published_at <= ?'];
$args = [now()];
if ($haveLang) {
    $where[] = 'p.lang = ?';
    $args[] = $l;
}
if ($cat) {
    $where[] = 'p.category_id = ?';
    $args[] = $cat['id'];
} elseif ($side) {
    $where[] = 'c.side = ?';
    $args[] = $side;
}
$sqlW = ' FROM blog_posts p LEFT JOIN blog_categories c ON c.id = p.category_id WHERE ' . implode(' AND ', $where);
$total = (int)q('SELECT COUNT(*)' . $sqlW, $args)->fetchColumn();
$pages = max(1, (int)ceil($total / BLOG_PER_PAGE));
$pg = min($pg, $pages);
$posts = q('SELECT p.*' . $sqlW . ' ORDER BY p.published_at DESC LIMIT ' . BLOG_PER_PAGE . ' OFFSET ' . (($pg - 1) * BLOG_PER_PAGE), $args)->fetchAll();

$link = function (array $q) {
    $q = array_filter($q, fn($v) => $v !== null && $v !== '' && $v !== 1);
    return '/blog/' . ($q ? '?' . http_build_query($q) : '');
};
$chips = '<a class="chip' . (!$cat && !$side ? ' on' : '') . '" href="/blog/">' . ($fr ? 'Tout' : 'All') . '</a>';
foreach (BLOG_SIDES as $s) {
    $chips .= '<span class="grp"><a class="chip side' . ($side === $s ? ' on' : '') . '" href="' . h($link(['side' => $s])) . '">' . h(side_name($s)) . '</a>';
    foreach ($cats as $c) {
        if ($c['side'] === $s) $chips .= '<a class="chip' . ($cat && $cat['id'] === $c['id'] ? ' on' : '') . '" href="' . h($link(['topic' => $c['slug']])) . '">' . h(cat_name($c)) . '</a>';
    }
    $chips .= '</span>';
}

$cards = '';
foreach ($posts as $p) {
    $c = $byId[$p['category_id']] ?? null;
    $cards .= '<article class="pcard ' . h($c['side'] ?? 'life') . '"><a href="' . h(post_url($p)) . '">'
        . '<span class="pimg">' . ($p['cover'] ? '<img src="' . h($p['cover']) . '" alt="" loading="lazy">' : '<span class="ph"><b>PS</b></span>') . '</span>'
        . '<span class="pbody">' . ($c ? '<span class="tag">' . h(cat_name($c)) . '</span>' : '')
        . '<h2>' . h($p['title']) . '</h2><p>' . h(blog_excerpt($p)) . '</p>'
        . '<span class="meta">' . h(blog_date($p['published_at'])) . ' · ' . reading_minutes($p['body']) . ' min' . ($p['lang'] !== $l ? ' · ' . strtoupper(h($p['lang'])) : '') . '</span></span></a></article>';
}
$pager = '';
if ($pages > 1) {
    $base = ['topic' => $cat['slug'] ?? null, 'side' => $side];
    $pager = '<nav class="pager" aria-label="Pages">'
        . ($pg > 1 ? '<a href="' . h($link($base + ['page' => $pg - 1])) . '">← ' . ($fr ? 'Plus récents' : 'Newer') . '</a>' : '<span></span>')
        . '<span>' . $pg . ' / ' . $pages . '</span>'
        . ($pg < $pages ? '<a href="' . h($link($base + ['page' => $pg + 1])) . '">' . ($fr ? 'Plus anciens' : 'Older') . ' →</a>' : '<span></span>') . '</nav>';
}

$title = $cat ? cat_name($cat) . ' · Blog' : ($side ? side_name($side) . ' · Blog' : 'Blog');
$empty = '<div class="bempty"><p>' . ($fr ? 'Pas encore d’article ici. Les premiers arrivent bientôt.' : 'No articles here yet. The first ones are coming soon.') . '</p>'
    . '<a class="btn" href="' . home_url() . '#sessions">' . ($fr ? 'Voir les sessions ouvertes' : 'See open sessions') . '</a></div>';
blog_page($title, '<header class="bhero"><p class="kick">Pit Stop Sessions</p><h1>' . ($cat ? h(cat_name($cat)) : ($side ? h(side_name($side)) : 'Blog')) . '</h1>'
    . '<p>' . ($fr ? 'Des idées courtes et concrètes pour souffler, avancer et mieux vivre, à la maison comme au travail.' : 'Short, practical ideas to breathe, move forward and live better, at home and at work.') . '</p></header>'
    . '<div class="chips">' . $chips . '</div>'
    . ($cards ? '<div class="pgrid">' . $cards . '</div>' . $pager : $empty),
    ['canonical' => $link(['topic' => $cat['slug'] ?? null, 'side' => $side, 'page' => $pg])]);
