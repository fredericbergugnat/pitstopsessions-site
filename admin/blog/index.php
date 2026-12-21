<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require_admin();

if (is_post()) {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $act = (string)($_POST['act'] ?? '');
    $p = q('SELECT * FROM blog_posts WHERE id = ?', [$id])->fetch();
    if ($p && $act === 'delete') {
        blog_delete_image($p['cover']);
        q('UPDATE blog_posts SET translation_id = NULL WHERE translation_id = ?', [$id]);
        q('DELETE FROM blog_posts WHERE id = ?', [$id]);
        $_SESSION['flash'] = t('b_deleted');
    } elseif ($p && in_array($act, ['publish', 'unpublish'], true)) {
        q('UPDATE blog_posts SET status = ?, published_at = COALESCE(published_at, ?), updated_at = ? WHERE id = ?',
            [$act === 'publish' ? 'published' : 'draft', now(), now(), $id]);
        $_SESSION['flash'] = t($act === 'publish' ? 'b_published' : 'b_unpublished');
    }
    redirect('/admin/blog/?' . http_build_query(['s' => $_POST['s'] ?? 'all', 'c' => $_POST['c'] ?? '']));
}
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$cats = blog_categories();
$catById = array_column($cats, null, 'id');
$s = in_array($_GET['s'] ?? '', ['draft', 'published'], true) ? $_GET['s'] : 'all';
$c = (int)($_GET['c'] ?? 0);
$where = [];
$args = [];
if ($s !== 'all') {
    $where[] = 'status = ?';
    $args[] = $s;
}
if ($c) {
    $where[] = 'category_id = ?';
    $args[] = $c;
}
$posts = q('SELECT id, slug, lang, title, status, category_id, cover, published_at, updated_at FROM blog_posts'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY COALESCE(published_at, updated_at) DESC LIMIT 500', $args)->fetchAll();
$counts = ['all' => 0, 'draft' => 0, 'published' => 0];
foreach (q('SELECT status, COUNT(*) AS n FROM blog_posts GROUP BY status')->fetchAll() as $x) {
    $counts[$x['status']] = (int)$x['n'];
    $counts['all'] += (int)$x['n'];
}

$tabs = '';
foreach (['all' => t('st_all'), 'published' => t('b_st_published'), 'draft' => t('b_st_draft')] as $k => $lab) {
    $tabs .= '<a href="/admin/blog/?' . http_build_query(['s' => $k, 'c' => $c ?: '']) . '"' . ($s === $k ? ' aria-current="true"' : '') . '>' . h($lab) . ' <b>' . $counts[$k] . '</b></a>';
}
$opts = '<option value="">' . h(t('b_all_cats')) . '</option>';
foreach ($cats as $x) $opts .= '<option value="' . (int)$x['id'] . '"' . ($c === (int)$x['id'] ? ' selected' : '') . '>' . h(side_name($x['side']) . ' · ' . cat_name($x)) . '</option>';

$rows = '';
foreach ($posts as $p) {
    $pub = $p['status'] === 'published';
    $rows .= '<tr><td class="thumb">' . ($p['cover'] ? '<img src="' . h($p['cover']) . '" alt="">' : '') . '</td>'
        . '<td class="ttl"><a href="/admin/blog/edit.php?id=' . (int)$p['id'] . '"><b>' . h($p['title']) . '</b></a><br><small>' . h(post_url($p)) . '</small></td>'
        . '<td><span class="pill ' . ($pub ? 'on' : 'off') . '">' . h(t($pub ? 'b_st_published' : 'b_st_draft')) . '</span></td>'
        . '<td>' . strtoupper(h($p['lang'])) . '</td>'
        . '<td>' . h(isset($catById[$p['category_id']]) ? cat_name($catById[$p['category_id']]) : '—') . '</td>'
        . '<td>' . h(substr($p['published_at'] ?: $p['updated_at'], 0, 10)) . '</td>'
        . '<td><form method="post" class="sts">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$p['id'] . '"><input type="hidden" name="s" value="' . h($s) . '"><input type="hidden" name="c" value="' . ($c ?: '') . '">'
        . '<a class="st" href="/admin/blog/edit.php?id=' . (int)$p['id'] . '">' . h(t('edit')) . '</a>'
        . ($pub ? '<a class="st" href="' . h(post_url($p)) . '" target="_blank" rel="noopener">' . h(t('b_view')) . '</a><button class="st" name="act" value="unpublish">' . h(t('b_unpublish')) . '</button>'
            : '<a class="st" href="' . h(post_url($p)) . '?preview=1" target="_blank" rel="noopener">' . h(t('b_preview')) . '</a><button class="st st-new" name="act" value="publish">' . h(t('b_publish')) . '</button>')
        . '<button class="st st-del" name="act" value="delete" data-confirm="' . h(t('b_del_confirm', ['t' => $p['title']])) . '">' . h(t('delete')) . '</button></form></td></tr>';
}

page('Blog', admin_tabs('blog') . '<div class="ahead"><h1>Blog</h1><a class="btn" href="/admin/blog/edit.php">+ ' . h(t('b_new')) . '</a></div>' . alert($flash, 'ok')
    . '<div class="tabs">' . $tabs . '<form method="get" class="catf"><input type="hidden" name="s" value="' . h($s) . '"><select name="c" onchange="this.form.submit()" aria-label="' . h(t('b_category')) . '">' . $opts . '</select></form></div>'
    . ($posts ? '<div class="scroll"><table class="posts"><thead><tr><th></th><th>' . h(t('b_title')) . '</th><th>' . h(t('status')) . '</th><th>' . h(t('b_lang')) . '</th><th>' . h(t('b_category')) . '</th><th>' . h(t('date')) . '</th><th></th></tr></thead><tbody>' . $rows . '</tbody></table></div>'
        : '<p class="small">' . h(t('b_none_admin')) . '</p>')
    . "<script>document.addEventListener('click',function(e){var b=e.target.closest('[data-confirm]');if(b&&!confirm(b.dataset.confirm))e.preventDefault()});</script>", true);
