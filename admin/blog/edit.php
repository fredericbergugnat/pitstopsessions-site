<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';
$me = require_admin();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$p = $id ? q('SELECT * FROM blog_posts WHERE id = ?', [$id])->fetch() : null;
if ($id && !$p) redirect('/admin/blog/');
$cats = blog_categories();
$catIds = array_map('intval', array_column($cats, 'id'));
$err = null;
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$v = $p ?: ['id' => 0, 'slug' => '', 'lang' => lang(), 'title' => '', 'excerpt' => '', 'body' => '', 'cover' => null, 'category_id' => null,
    'translation_id' => null, 'status' => 'draft', 'published_at' => null];

if (is_post()) {
    csrf_check();
    $v['title'] = trim(preg_replace('/\s+/u', ' ', (string)($_POST['title'] ?? '')));
    $v['lang'] = ($_POST['lang'] ?? '') === 'fr' ? 'fr' : 'en';
    $v['excerpt'] = trim(preg_replace('/\s+/u', ' ', (string)($_POST['excerpt'] ?? '')));
    $v['body'] = clean_html((string)($_POST['body'] ?? ''));
    $cat = (int)($_POST['category_id'] ?? 0);
    $v['category_id'] = in_array($cat, $catIds, true) ? $cat : null;
    $tr = (int)($_POST['translation_id'] ?? 0);
    $v['translation_id'] = $tr && $tr !== (int)$v['id'] && q('SELECT id FROM blog_posts WHERE id = ? AND lang <> ?', [$tr, $v['lang']])->fetchColumn() ? $tr : null;
    $slugIn = trim((string)($_POST['slug'] ?? ''));
    $want = (string)($_POST['go'] ?? 'save');
    $status = $want === 'publish' ? 'published' : ($want === 'draft' ? 'draft' : ($v['status'] ?? 'draft'));
    $date = trim((string)($_POST['published_at'] ?? ''));

    if ($v['title'] === '' || mb_strlen($v['title']) > 200) {
        $err = t('b_err_title');
    } elseif (mb_strlen($v['excerpt']) > 400) {
        $err = t('b_err_excerpt');
    } elseif ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $err = t('b_err_date');
    } else {
        try {
            if (!empty($_FILES['cover']['name'])) {
                $new = blog_save_image($_FILES['cover']);
                if ($v['cover']) blog_delete_image($v['cover']);
                $v['cover'] = $new;
            } elseif (!empty($_POST['cover_remove']) && $v['cover']) {
                blog_delete_image($v['cover']);
                $v['cover'] = null;
            }
        } catch (RuntimeException $e) {
            $err = $e->getMessage();
        }
    }

    if (!$err) {
        $v['slug'] = unique_slug(slugify($slugIn !== '' ? $slugIn : $v['title']), (int)$v['id']);
        $v['status'] = $status;
        if ($date !== '') {
            $v['published_at'] = $date . ' ' . ($v['published_at'] ? substr($v['published_at'], 11, 8) : gmdate('H:i:s'));
        } elseif ($status === 'published' && !$v['published_at']) {
            $v['published_at'] = now();
        }
        $cols = [$v['slug'], $v['lang'], $v['title'], $v['excerpt'], $v['body'], $v['cover'], $v['category_id'], $v['translation_id'], $v['status'], $v['published_at'], now()];
        if ($v['id']) {
            q('UPDATE blog_posts SET slug = ?, lang = ?, title = ?, excerpt = ?, body = ?, cover = ?, category_id = ?, translation_id = ?, status = ?, published_at = ?, updated_at = ? WHERE id = ?',
                array_merge($cols, [$v['id']]));
        } else {
            q('INSERT INTO blog_posts (slug, lang, title, excerpt, body, cover, category_id, translation_id, status, published_at, updated_at, author_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                array_merge($cols, [$me['id'], now()]));
            $v['id'] = (int)db()->lastInsertId();
        }
        // Keep the translation link both ways.
        q('UPDATE blog_posts SET translation_id = NULL WHERE translation_id = ? AND id <> ?', [$v['id'], (int)$v['translation_id']]);
        if ($v['translation_id']) q('UPDATE blog_posts SET translation_id = ? WHERE id = ?', [$v['id'], $v['translation_id']]);

        $_SESSION['flash'] = t($status === 'published' ? ($want === 'publish' && ($p['status'] ?? '') !== 'published' ? 'b_published' : 'b_saved') : 'b_saved_draft');
        redirect('/admin/blog/edit.php?id=' . $v['id']);
    }
}

$catOpts = '<option value="">' . h(t('b_no_cat')) . '</option>';
foreach (BLOG_SIDES as $side) {
    $catOpts .= '<optgroup label="' . h(side_name($side)) . '">';
    foreach ($cats as $c) {
        if ($c['side'] === $side) $catOpts .= '<option value="' . (int)$c['id'] . '"' . ((int)$v['category_id'] === (int)$c['id'] ? ' selected' : '') . '>' . h(cat_name($c)) . '</option>';
    }
    $catOpts .= '</optgroup>';
}
$trOpts = '<option value="">' . h(t('b_no_translation')) . '</option>';
foreach (q('SELECT id, lang, title FROM blog_posts WHERE id <> ? ORDER BY updated_at DESC LIMIT 300', [(int)$v['id']])->fetchAll() as $o) {
    $trOpts .= '<option value="' . (int)$o['id'] . '" data-lang="' . h($o['lang']) . '"' . ((int)$v['translation_id'] === (int)$o['id'] ? ' selected' : '') . '>' . strtoupper(h($o['lang'])) . ' · ' . h($o['title']) . '</option>';
}
$pub = $v['status'] === 'published';
$ico = fn(string $d) => '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">' . $d . '</svg>';
$tb = [
    ['bold', '<b>B</b>', t('ed_bold')],
    ['italic', '<i>I</i>', t('ed_italic')],
    ['underline', '<u>U</u>', t('ed_underline')],
    ['strikeThrough', '<s>S</s>', t('ed_strike')],
    ['|'],
    ['h2', 'H2', t('ed_h2')],
    ['h3', 'H3', t('ed_h3')],
    ['p', '¶', t('ed_p')],
    ['blockquote', $ico('<path d="M7 7h4v4c0 3-2 5-4 6M15 7h4v4c0 3-2 5-4 6"/>'), t('ed_quote')],
    ['|'],
    ['insertUnorderedList', $ico('<path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>'), t('ed_ul')],
    ['insertOrderedList', $ico('<path d="M10 6h10M10 12h10M10 18h10M4 4v4M3 18h3l-3 3h3"/>'), t('ed_ol')],
    ['|'],
    ['link', $ico('<path d="M10 14a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-1 1M14 10a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l1-1"/>'), t('ed_link')],
    ['unlink', $ico('<path d="M10 14a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-1 1M14 10a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l1-1M3 3l18 18"/>'), t('ed_unlink')],
    ['image', $ico('<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 17l-5-5-9 8"/>'), t('ed_image')],
    ['insertHorizontalRule', '—', t('ed_hr')],
    ['|'],
    ['removeFormat', $ico('<path d="M6 4h12M12 4l-4 16M4 20h8M15 15l6 6M21 15l-6 6"/>'), t('ed_clear')],
    ['undo', '↶', t('ed_undo')],
    ['redo', '↷', t('ed_redo')],
    ['source', '&lt;/&gt;', t('ed_source')],
];
$bar = '';
foreach ($tb as $b) {
    $bar .= $b[0] === '|' ? '<span class="sep"></span>' : '<button type="button" data-cmd="' . $b[0] . '" title="' . h($b[2]) . '" aria-label="' . h($b[2]) . '">' . $b[1] . '</button>';
}

$body = admin_tabs('blog')
    . '<div class="ahead"><h1>' . h($v['id'] ? t('b_edit') : t('b_new')) . '</h1>'
    . ($v['id'] ? '<a class="st" href="' . h(post_url($v)) . ($pub ? '' : '?preview=1') . '" target="_blank" rel="noopener">' . h($pub ? t('b_view') : t('b_preview')) . ' ↗</a>' : '')
    . '<a class="st" href="/admin/blog/">← ' . h(t('b_back_list')) . '</a></div>'
    . alert($err) . alert($flash, 'ok')
    . '<form method="post" enctype="multipart/form-data" class="bedit" id="bedit">' . csrf_field()
    . '<input type="hidden" name="id" value="' . (int)$v['id'] . '">'
    . '<div class="bcols"><div class="bmain">'
    . '<label>' . h(t('b_title')) . '<input name="title" id="b-title" required maxlength="200" value="' . h($v['title']) . '"></label>'
    . '<div class="edwrap"><span class="lbl">' . h(t('b_body')) . '</span><div class="edbar" role="toolbar">' . $bar . '</div>'
    . '<div class="ed prose" id="ed" contenteditable="true" spellcheck="true" data-ph="' . h(t('b_body_ph')) . '">' . $v['body'] . '</div>'
    . '<textarea name="body" id="b-body" class="src" hidden spellcheck="false">' . h($v['body']) . '</textarea>'
    . '<div class="imgbar" id="imgbar" hidden><label>' . h(t('ed_alt')) . '<input id="img-alt"></label><button type="button" class="st" id="img-wide">' . h(t('ed_img_size')) . '</button><button type="button" class="st st-del" id="img-del">' . h(t('delete')) . '</button></div>'
    . '<input type="file" id="ed-file" accept="image/jpeg,image/png,image/webp,image/gif" hidden><p class="small" id="ed-msg" aria-live="polite"></p></div>'
    . '<label>' . h(t('b_excerpt')) . ' <small>' . h(t('b_excerpt_hint')) . '</small><textarea name="excerpt" maxlength="400" rows="3">' . h($v['excerpt']) . '</textarea></label>'
    . '</div><aside class="bside">'
    . '<div class="box"><p class="small">' . h(t('status')) . ' : <span class="pill ' . ($pub ? 'on' : 'off') . '">' . h(t($pub ? 'b_st_published' : 'b_st_draft')) . '</span></p>'
    . ($pub ? '<button class="btn" name="go" value="save">' . h(t('b_update')) . '</button><button class="st" name="go" value="draft">' . h(t('b_unpublish')) . '</button>'
        : '<button class="btn" name="go" value="publish">' . h(t('b_publish')) . '</button><button class="st" name="go" value="draft">' . h(t('b_save_draft')) . '</button>')
    . '</div>'
    . '<label>' . h(t('b_category')) . '<select name="category_id">' . $catOpts . '</select></label>'
    . '<label>' . h(t('b_lang')) . '<select name="lang" id="b-lang"><option value="en"' . ($v['lang'] === 'en' ? ' selected' : '') . '>English</option><option value="fr"' . ($v['lang'] === 'fr' ? ' selected' : '') . '>Français</option></select></label>'
    . '<label>' . h(t('b_cover')) . '<span class="cover" id="cover-prev">' . ($v['cover'] ? '<img src="' . h($v['cover']) . '" alt="">' : '') . '</span>'
    . '<input type="file" name="cover" id="cover" accept="image/jpeg,image/png,image/webp,image/gif"></label>'
    . ($v['cover'] ? '<label class="chk"><input type="checkbox" name="cover_remove" value="1"> ' . h(t('b_cover_remove')) . '</label>' : '')
    . '<label>' . h(t('b_slug')) . ' <small>pitstopsessions.com/blog/…</small><input name="slug" id="b-slug" maxlength="100" value="' . h($v['slug']) . '" placeholder="' . h(t('b_slug_auto')) . '"></label>'
    . '<label>' . h(t('b_date')) . ' <small>' . h(t('b_date_hint')) . '</small><input type="date" name="published_at" value="' . h($v['published_at'] ? substr($v['published_at'], 0, 10) : '') . '"></label>'
    . '<label>' . h(t('b_translation')) . ' <small>' . h(t('b_translation_hint')) . '</small><select name="translation_id" id="b-tr">' . $trOpts . '</select></label>'
    . '</aside></div></form>';

$csrf = json_encode(csrf_token());
$T = json_encode(['link' => t('ed_link_ask'), 'up' => t('ed_uploading'), 'done' => t('ed_uploaded'), 'leave' => t('ed_leave')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
$body .= <<<JS
<script>
(function(){
var ed=document.getElementById('ed'),src=document.getElementById('b-body'),form=document.getElementById('bedit'),file=document.getElementById('ed-file'),msg=document.getElementById('ed-msg');
var T=$T,CSRF=$csrf,dirty=false,srcMode=false,sel=null,img=null;
try{document.execCommand('defaultParagraphSeparator',false,'p')}catch(e){}
ed.addEventListener('focus',function(){if(!ed.innerHTML.trim()){ed.innerHTML='<p><br></p>';var r=document.createRange();r.setStart(ed.firstChild,0);r.collapse(true);var s=window.getSelection();s.removeAllRanges();s.addRange(r)}});
function save(){var r=window.getSelection();if(r.rangeCount&&ed.contains(r.anchorNode))sel=r.getRangeAt(0).cloneRange()}
function restore(){ed.focus();if(sel){var r=window.getSelection();r.removeAllRanges();r.addRange(sel)}}
ed.addEventListener('keyup',save);ed.addEventListener('mouseup',save);ed.addEventListener('input',function(){dirty=true;save()});
form.addEventListener('input',function(){dirty=true});
function block(tag){restore();var cur=document.queryCommandValue('formatBlock').toLowerCase();document.execCommand('formatBlock',false,cur===tag?'p':tag)}
function upload(f){
 if(!f)return;msg.textContent=T.up;
 var fd=new FormData();fd.append('csrf',CSRF);fd.append('image',f);
 fetch('/admin/blog/upload.php',{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){
  if(!j.url){msg.textContent=j.error||'Error';return}
  restore();document.execCommand('insertHTML',false,'<p><img src="'+j.url+'" alt=""></p><p><br></p>');dirty=true;msg.textContent=T.done;
 }).catch(function(){msg.textContent='Upload error'});
}
document.querySelector('.edbar').addEventListener('mousedown',function(e){if(e.target.closest('button'))e.preventDefault()});
document.querySelector('.edbar').addEventListener('click',function(e){
 var b=e.target.closest('button');if(!b)return;var c=b.dataset.cmd;
 if(c==='source'){
  srcMode=!srcMode;b.setAttribute('aria-pressed',srcMode);
  if(srcMode){src.value=ed.innerHTML;src.hidden=false;ed.hidden=true;src.focus()}else{ed.innerHTML=src.value;src.hidden=true;ed.hidden=false;ed.focus()}
  document.querySelectorAll('.edbar button:not([data-cmd=source])').forEach(function(x){x.disabled=srcMode});return;
 }
 if(c==='h2'||c==='h3'||c==='p'||c==='blockquote'){block(c);dirty=true;return}
 if(c==='link'){restore();var u=prompt(T.link,'https://');if(u&&u!=='https://')document.execCommand('createLink',false,u);dirty=true;return}
 if(c==='image'){save();file.value='';file.click();return}
 restore();document.execCommand(c,false,null);dirty=true;
});
file.addEventListener('change',function(){upload(file.files[0])});
ed.addEventListener('paste',function(e){var f=e.clipboardData&&[].find.call(e.clipboardData.files||[],function(x){return x.type.indexOf('image/')===0});if(f){e.preventDefault();save();upload(f)}});
ed.addEventListener('drop',function(e){var f=e.dataTransfer&&[].find.call(e.dataTransfer.files||[],function(x){return x.type.indexOf('image/')===0});if(f){e.preventDefault();
 var r=document.caretRangeFromPoint?document.caretRangeFromPoint(e.clientX,e.clientY):null;if(r)sel=r;upload(f)}});
// Click an image: alt text, size, delete.
var bar=document.getElementById('imgbar'),alt=document.getElementById('img-alt');
ed.addEventListener('click',function(e){
 if(img)img.classList.remove('picked');img=e.target.tagName==='IMG'?e.target:null;
 if(img){img.classList.add('picked');alt.value=img.getAttribute('alt')||'';bar.hidden=false}else bar.hidden=true;
});
alt.addEventListener('input',function(){if(img){img.setAttribute('alt',alt.value);dirty=true}});
document.getElementById('img-del').addEventListener('click',function(){if(img){var p=img.parentNode;img.remove();if(p&&p.tagName==='P'&&!p.textContent.trim()&&!p.querySelector('img'))p.remove();img=null;bar.hidden=true;dirty=true}});
document.getElementById('img-wide').addEventListener('click',function(){if(img){img.width?img.removeAttribute('width'):img.setAttribute('width','360');dirty=true}});
// Cover preview.
document.getElementById('cover').addEventListener('change',function(){var f=this.files[0],p=document.getElementById('cover-prev');if(f){p.innerHTML='';var i=new Image();i.src=URL.createObjectURL(f);p.appendChild(i)}});
// Translation list: only posts in the other language.
var lg=document.getElementById('b-lang'),tr=document.getElementById('b-tr');
function trf(){[].forEach.call(tr.options,function(o){if(o.dataset.lang){o.hidden=o.dataset.lang===lg.value;if(o.hidden&&o.selected)tr.value=''}})}
lg.addEventListener('change',trf);trf();
form.addEventListener('submit',function(){if(img)img.classList.remove('picked');src.value=srcMode?src.value:ed.innerHTML;dirty=false});
window.addEventListener('beforeunload',function(e){if(dirty){e.preventDefault();e.returnValue=T.leave}});
})();
</script>
JS;
page($v['id'] ? t('b_edit') : t('b_new'), $body, true);
