<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require_admin();
$err = null;

if (is_post()) {
    csrf_check();
    $act = (string)($_POST['act'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $en = trim((string)($_POST['name_en'] ?? ''));
    $fr = trim((string)($_POST['name_fr'] ?? ''));
    $side = in_array($_POST['side'] ?? '', BLOG_SIDES, true) ? $_POST['side'] : 'life';
    if ($act === 'delete' && $id) {
        $n = (int)q('SELECT COUNT(*) FROM blog_posts WHERE category_id = ?', [$id])->fetchColumn();
        q('UPDATE blog_posts SET category_id = NULL WHERE category_id = ?', [$id]);
        q('DELETE FROM blog_categories WHERE id = ?', [$id]);
        $_SESSION['flash'] = t('c_deleted', ['n' => $n]);
        redirect('/admin/blog/categories.php');
    } elseif (in_array($act, ['save', 'add'], true)) {
        if ($en === '' || $fr === '' || mb_strlen($en) > 80 || mb_strlen($fr) > 80) {
            $err = t('c_err_names');
        } else {
            $slug = slugify((string)($_POST['slug'] ?? '') ?: $en);
            $taken = q('SELECT id FROM blog_categories WHERE slug = ? AND id <> ?', [$slug, $act === 'add' ? 0 : $id])->fetchColumn();
            if ($taken) {
                $err = t('c_err_slug');
            } elseif ($act === 'add') {
                $pos = (int)q('SELECT COALESCE(MAX(position), 0) FROM blog_categories')->fetchColumn() + 1;
                q('INSERT INTO blog_categories (slug, side, name_en, name_fr, position) VALUES (?, ?, ?, ?, ?)', [$slug, $side, $en, $fr, $pos]);
                $_SESSION['flash'] = t('c_added');
                redirect('/admin/blog/categories.php');
            } else {
                $pos = (int)($_POST['position'] ?? 0);
                q('UPDATE blog_categories SET slug = ?, side = ?, name_en = ?, name_fr = ?, position = ? WHERE id = ?', [$slug, $side, $en, $fr, $pos, $id]);
                $_SESSION['flash'] = t('c_saved');
                redirect('/admin/blog/categories.php');
            }
        }
    }
}
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$counts = [];
foreach (q('SELECT category_id, COUNT(*) AS n FROM blog_posts GROUP BY category_id')->fetchAll() as $x) $counts[(int)$x['category_id']] = (int)$x['n'];
$sideSel = function (string $cur): string {
    $o = '<select name="side" aria-label="' . h(t('c_side')) . '">';
    foreach (BLOG_SIDES as $s) $o .= '<option value="' . $s . '"' . ($s === $cur ? ' selected' : '') . '>' . h(side_name($s)) . '</option>';
    return $o . '</select>';
};
$rows = '';
foreach (blog_categories() as $c) {
    $n = $counts[(int)$c['id']] ?? 0;
    $rows .= '<form method="post" class="catrow">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$c['id'] . '">'
        . $sideSel($c['side'])
        . '<input name="name_en" value="' . h($c['name_en']) . '" aria-label="' . h(t('c_name_en')) . '" required maxlength="80">'
        . '<input name="name_fr" value="' . h($c['name_fr']) . '" aria-label="' . h(t('c_name_fr')) . '" required maxlength="80">'
        . '<input name="slug" value="' . h($c['slug']) . '" aria-label="' . h(t('b_slug')) . '" maxlength="60">'
        . '<input name="position" type="number" value="' . (int)$c['position'] . '" aria-label="' . h(t('c_position')) . '" class="pos">'
        . '<span class="small">' . h(t('c_posts', ['n' => $n])) . '</span>'
        . '<span class="acts"><button class="st st-new" name="act" value="save">' . h(t('save')) . '</button>'
        . '<button class="st st-del" name="act" value="delete" data-confirm="' . h(t($n ? 'c_del_confirm_posts' : 'c_del_confirm', ['n' => $n, 'c' => cat_name($c)])) . '">' . h(t('delete')) . '</button></span></form>';
}
page(t('b_categories'), admin_tabs('cats') . '<h1>' . h(t('b_categories')) . '</h1><p class="small">' . h(t('c_intro')) . '</p>' . alert($err) . alert($flash, 'ok')
    . '<div class="cathead"><span>' . h(t('c_side')) . '</span><span>' . h(t('c_name_en')) . '</span><span>' . h(t('c_name_fr')) . '</span><span>' . h(t('b_slug')) . '</span><span>' . h(t('c_position')) . '</span></div>'
    . '<div class="cats">' . $rows . '</div>'
    . '<h2>' . h(t('c_add')) . '</h2><form method="post" class="catrow add">' . csrf_field() . $sideSel('life')
    . '<input name="name_en" placeholder="' . h(t('c_name_en')) . '" required maxlength="80"><input name="name_fr" placeholder="' . h(t('c_name_fr')) . '" required maxlength="80">'
    . '<input name="slug" placeholder="' . h(t('b_slug_auto')) . '" maxlength="60"><button class="btn" name="act" value="add">' . h(t('c_add_btn')) . '</button></form>'
    . "<script>document.addEventListener('click',function(e){var b=e.target.closest('[data-confirm]');if(b&&!confirm(b.dataset.confirm))e.preventDefault()});</script>", true);
