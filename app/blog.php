<?php
// Blog: categories (the site's Life / Work topics), posts, HTML cleaning, images, public layout.

const BLOG_SIDES = ['life', 'work'];
const BLOG_PER_PAGE = 9;
const BLOG_IMG_MAX_BYTES = 10 * 1024 * 1024;
const BLOG_IMG_MAX_W = 1600;

// Same eight topics as the homepage. Seeded once; editable in /admin/blog/categories.php.
const BLOG_SEED_CATEGORIES = [
    ['energy', 'life', 'Energy & Calm', 'Énergie et calme'],
    ['strength', 'life', 'Inner Strength', 'Force intérieure'],
    ['relationship', 'life', 'Relationship', 'Relations'],
    ['fresh', 'life', 'Fresh Start', 'Nouveau départ'],
    ['success', 'work', 'Success', 'Réussite'],
    ['focus', 'work', 'Focus', 'Concentration'],
    ['leading', 'work', 'Leading People', 'Mener les autres'],
    ['resilience', 'work', 'Resilience', 'Résilience'],
];

function blog_migrate(PDO $pdo): void
{
    $mysql = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
    $id = $mysql ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $ref = $mysql ? 'INT UNSIGNED' : 'INTEGER';
    $long = $mysql ? 'MEDIUMTEXT' : 'TEXT';
    $tail = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

    $pdo->exec("CREATE TABLE IF NOT EXISTS blog_categories (
        id $id,
        slug VARCHAR(60) NOT NULL UNIQUE,
        side VARCHAR(10) NOT NULL DEFAULT 'life',
        name_en VARCHAR(80) NOT NULL,
        name_fr VARCHAR(80) NOT NULL,
        position INT NOT NULL DEFAULT 0
    )$tail");

    $pdo->exec("CREATE TABLE IF NOT EXISTS blog_posts (
        id $id,
        slug VARCHAR(120) NOT NULL UNIQUE,
        lang VARCHAR(2) NOT NULL DEFAULT 'en',
        title VARCHAR(200) NOT NULL,
        excerpt VARCHAR(400) NOT NULL DEFAULT '',
        body $long NOT NULL,
        cover VARCHAR(200) NULL,
        category_id $ref NULL,
        translation_id $ref NULL,
        status VARCHAR(10) NOT NULL DEFAULT 'draft',
        author_id $ref NULL,
        published_at DATETIME NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL
    )$tail");
    try {
        $pdo->exec('CREATE INDEX blog_posts_list ON blog_posts (status, lang, published_at)');
    } catch (PDOException $e) {
        // already there
    }

    if ((int)$pdo->query('SELECT COUNT(*) FROM blog_categories')->fetchColumn() === 0) {
        $st = $pdo->prepare('INSERT INTO blog_categories (slug, side, name_en, name_fr, position) VALUES (?, ?, ?, ?, ?)');
        foreach (BLOG_SEED_CATEGORIES as $i => $c) $st->execute([$c[0], $c[1], $c[2], $c[3], $i + 1]);
    }
}

/* ---------- data ---------- */

function blog_categories(): array
{
    return q('SELECT * FROM blog_categories ORDER BY ' . "CASE side WHEN 'life' THEN 0 ELSE 1 END" . ', position, id')->fetchAll();
}

function cat_name(array $c, ?string $l = null): string
{
    return ($l ?? lang()) === 'fr' ? $c['name_fr'] : $c['name_en'];
}

function side_name(string $side, ?string $l = null): string
{
    $fr = ($l ?? lang()) === 'fr';
    return $side === 'work' ? ($fr ? 'Travail' : 'Work') : ($fr ? 'Vie' : 'Life');
}

function slugify(string $s): string
{
    $s = mb_strtolower(trim($s));
    if (function_exists('transliterator_transliterate')) {
        $t = transliterator_transliterate('Any-Latin; Latin-ASCII', $s);
        if (is_string($t)) $s = $t;
    } else {
        $s = strtr($s, ['à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'õ' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u',
            'ÿ' => 'y', 'ñ' => 'n', 'œ' => 'oe', 'æ' => 'ae', 'ß' => 'ss', '’' => '-', "'" => '-']);
    }
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    $s = trim((string)$s, '-');
    return substr($s, 0, 100) ?: 'post';
}

function unique_slug(string $base, int $exceptId = 0): string
{
    $slug = $base;
    for ($i = 2; ; $i++) {
        $hit = q('SELECT id FROM blog_posts WHERE slug = ? AND id <> ?', [$slug, $exceptId])->fetchColumn();
        if (!$hit) return $slug;
        $slug = substr($base, 0, 95) . '-' . $i;
    }
}

function post_url(array $p): string
{
    return '/blog/' . rawurlencode($p['slug']);
}

function blog_excerpt(array $p, int $len = 180): string
{
    if (trim($p['excerpt']) !== '') return $p['excerpt'];
    $txt = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $p['body'])), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    return mb_strlen($txt) > $len ? rtrim(mb_substr($txt, 0, $len - 1)) . '…' : $txt;
}

function reading_minutes(string $html): int
{
    $words = str_word_count(strip_tags($html));
    return max(1, (int)round($words / 220));
}

function blog_date(string $dt, ?string $l = null): string
{
    $ts = strtotime($dt . ' UTC');
    if (($l ?? lang()) === 'fr') {
        $m = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        return gmdate('j', $ts) . ' ' . $m[(int)gmdate('n', $ts) - 1] . ' ' . gmdate('Y', $ts);
    }
    return gmdate('j F Y', $ts);
}

/* ---------- HTML cleaning: only what the editor produces is kept ---------- */

function clean_html(string $html): string
{
    $allowed = [
        'p' => [], 'br' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'a' => ['href', 'title'], 'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [], 'hr' => [], 'code' => [], 'pre' => [],
        'img' => ['src', 'alt', 'width', 'height'], 'figure' => [], 'figcaption' => [], 'sub' => [], 'sup' => [],
    ];
    $drop = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math', 'template', 'noscript', 'head', 'title', 'meta', 'link'];
    if (trim($html) === '') return '';

    $doc = new DOMDocument('1.0', 'UTF-8');
    $prev = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><!DOCTYPE html><html><body><div id="root">' . $html . '</div></body></html>', LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    $root = $doc->getElementById('root');
    if (!$root) return '';

    $walk = function (DOMNode $node) use (&$walk, $allowed, $drop, $doc) {
        for ($c = $node->firstChild; $c; $c = $next) {
            $next = $c->nextSibling;
            if ($c instanceof DOMComment || $c instanceof DOMProcessingInstruction) {
                $node->removeChild($c);
                continue;
            }
            if (!$c instanceof DOMElement) continue;
            $tag = strtolower($c->tagName);
            if (in_array($tag, $drop, true)) {
                $node->removeChild($c);
                continue;
            }
            $walk($c);
            if (!isset($allowed[$tag])) {
                // Unknown wrapper (div, span, font…): keep its content, lose the tag. A div becomes a paragraph.
                if ($tag === 'div' && $c->hasChildNodes()) {
                    $p = $doc->createElement('p');
                    while ($c->firstChild) $p->appendChild($c->firstChild);
                    $node->replaceChild($p, $c);
                } else {
                    while ($c->firstChild) $node->insertBefore($c->firstChild, $c);
                    $node->removeChild($c);
                }
                continue;
            }
            foreach (iterator_to_array($c->attributes) as $a) {
                if (!in_array(strtolower($a->name), $allowed[$tag], true)) $c->removeAttribute($a->name);
            }
            if ($tag === 'a') {
                $href = trim($c->getAttribute('href'));
                if ($href === '' || !preg_match('~^(https?://|mailto:|/(?!/)|#)~i', $href)) {
                    $c->removeAttribute('href');
                } elseif (preg_match('~^https?://~i', $href) && !preg_match('~^https?://(www\.)?pitstopsessions\.com(/|$)~i', $href)) {
                    $c->setAttribute('target', '_blank');
                    $c->setAttribute('rel', 'noopener');
                }
            }
            if ($tag === 'img') {
                $src = trim($c->getAttribute('src'));
                if (!preg_match('~^(/blog/img/[0-9]{4}/[0-9]{2}/[a-f0-9]{24}\.(jpg|png|webp|gif)|https://[^\s"<>]+)$~i', $src)) {
                    $node->removeChild($c);
                    continue;
                }
                foreach (['width', 'height'] as $d) {
                    if ($c->hasAttribute($d) && !ctype_digit($c->getAttribute($d))) $c->removeAttribute($d);
                }
                $c->setAttribute('loading', 'lazy');
                if (!$c->hasAttribute('alt')) $c->setAttribute('alt', '');
            }
        }
    };
    $walk($root);

    // Loose text at the top level (first line typed in the editor) goes into a paragraph.
    $blocks = ['p', 'h2', 'h3', 'h4', 'ul', 'ol', 'blockquote', 'hr', 'pre', 'figure'];
    $para = null;
    for ($c = $root->firstChild; $c; $c = $next) {
        $next = $c->nextSibling;
        $isBlock = $c instanceof DOMElement && in_array(strtolower($c->tagName), $blocks, true);
        if ($isBlock) {
            $para = null;
            continue;
        }
        if ($c instanceof DOMText && trim($c->data) === '' && !$para) continue;
        if ($c instanceof DOMElement && strtolower($c->tagName) === 'br' && !$para) {
            $root->removeChild($c);
            continue;
        }
        if (!$para) {
            $para = $doc->createElement('p');
            $root->insertBefore($para, $c);
        }
        $para->appendChild($c);
    }

    $out = '';
    foreach ($root->childNodes as $c) $out .= $doc->saveHTML($c);
    // Empty paragraphs left by the editor.
    $out = preg_replace('~<p>(\s|&nbsp;|<br>)*</p>~u', '', $out);
    return trim((string)$out);
}

/* ---------- images: stored outside public_html so a redeploy never deletes them ---------- */

function blog_img_dir(): string
{
    return cfg_dir() . '/uploads/blog';
}

// Saves an uploaded image (resized, metadata removed) and returns its public path, or throws with a message for the admin.
function blog_save_image(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException(in_array($file['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            ? t('b_err_img_big') : t('b_err_img'));
    }
    if ($file['size'] > BLOG_IMG_MAX_BYTES) throw new RuntimeException(t('b_err_img_big'));
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
    if (!$info || !isset($types[$info[2]])) throw new RuntimeException(t('b_err_img_type'));
    $ext = $types[$info[2]];

    $sub = gmdate('Y/m');
    $dir = blog_img_dir() . '/' . $sub;
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('Cannot create ' . $dir);
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = $dir . '/' . $name;

    $done = false;
    // Re-encode with GD (strips location data, shrinks big photos). Animated GIFs are kept as they are.
    if ($ext !== 'gif' && function_exists('imagecreatetruecolor')) {
        $src = match ($ext) {
            'jpg' => @imagecreatefromjpeg($file['tmp_name']),
            'png' => @imagecreatefrompng($file['tmp_name']),
            'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file['tmp_name']) : false,
        };
        if ($src) {
            if ($ext === 'jpg' && function_exists('exif_read_data')) {
                $o = (int)(@exif_read_data($file['tmp_name'])['Orientation'] ?? 1);
                $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
                if ($rot) {
                    $r = imagerotate($src, $rot, 0);
                    if ($r) {
                        imagedestroy($src);
                        $src = $r;
                    }
                }
            }
            $w = imagesx($src);
            $hgt = imagesy($src);
            if ($w > BLOG_IMG_MAX_W) {
                $nh = (int)round($hgt * BLOG_IMG_MAX_W / $w);
                $dst = imagecreatetruecolor(BLOG_IMG_MAX_W, $nh);
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                imagecopyresampled($dst, $src, 0, 0, 0, 0, BLOG_IMG_MAX_W, $nh, $w, $hgt);
                imagedestroy($src);
                $src = $dst;
            } else {
                imagesavealpha($src, true);
            }
            $done = match ($ext) {
                'jpg' => imagejpeg($src, $dest, 84),
                'png' => imagepng($src, $dest, 7),
                'webp' => imagewebp($src, $dest, 84),
            };
            imagedestroy($src);
        }
    }
    if (!$done && !move_uploaded_file($file['tmp_name'], $dest)) throw new RuntimeException(t('b_err_img'));
    @chmod($dest, 0644);
    return '/blog/img/' . $sub . '/' . $name;
}

function blog_delete_image(?string $path): void
{
    if ($path && preg_match('~^/blog/img/([0-9]{4}/[0-9]{2}/[a-f0-9]{24}\.(jpg|png|webp|gif))$~', $path, $m)) {
        @unlink(blog_img_dir() . '/' . $m[1]);
    }
}

/* ---------- public layout (same look as the homepage) ---------- */

function home_url(?string $l = null): string
{
    return ($l ?? lang()) === 'fr' ? '/fr/' : '/';
}

function blog_page(string $title, string $body, array $meta = []): void
{
    $l = lang();
    $u = current_user();
    $home = home_url($l);
    $fr = $l === 'fr';
    $base = rtrim((string)cfg('base_url', 'https://pitstopsessions.com'), '/');
    $canon = $meta['canonical'] ?? null;
    $desc = $meta['description'] ?? ($fr ? 'Des idées courtes et concrètes pour souffler, avancer et mieux vivre, à la maison comme au travail.' : 'Short, practical ideas to breathe, move forward and live better, at home and at work.');
    $img = $meta['image'] ?? '/assets/og/pitstop-' . $l . '.png';
    if (str_starts_with($img, '/')) $img = $base . $img;

    $acct = $u ? '<a href="/account/">' . h(t('account')) . '</a>' . ($u['role'] === 'admin' ? '<a href="/admin/blog/">' . h(t('admin')) . '</a>' : '')
        : '<a href="/login.php">' . h(t('login')) . '</a>';
    $langs = '<a href="' . lang_link('en') . '"' . ($l === 'en' ? ' aria-current="true"' : '') . '>EN</a><a href="' . lang_link('fr') . '"' . ($l === 'fr' ? ' aria-current="true"' : '') . '>FR</a>';
    $ig = '<svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1.2" fill="currentColor" stroke="none"/></svg>';

    echo '<!DOCTYPE html><html lang="' . $l . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . h($title) . ' | Pit Stop Sessions</title><meta name="description" content="' . h($desc) . '">'
        . (!empty($meta['noindex']) ? '<meta name="robots" content="noindex">' : '')
        . ($canon ? '<link rel="canonical" href="' . h($base . $canon) . '">' : '')
        . ($meta['alternates'] ?? '')
        . '<meta property="og:type" content="' . (isset($meta['article']) ? 'article' : 'website') . '"><meta property="og:site_name" content="Pit Stop Sessions">'
        . '<meta property="og:title" content="' . h($title) . '"><meta property="og:description" content="' . h($desc) . '"><meta property="og:image" content="' . h($img) . '">'
        . ($canon ? '<meta property="og:url" content="' . h($base . $canon) . '">' : '') . '<meta name="twitter:card" content="summary_large_image">'
        . '<meta name="theme-color" content="#0f4c5c"><link rel="icon" href="/favicon.ico" sizes="48x48"><link rel="icon" type="image/png" sizes="32x32" href="/assets/icons/icon-32.png"><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png"><link rel="manifest" href="/manifest.webmanifest">'
        . '<link rel="alternate" type="application/rss+xml" title="Pit Stop Sessions blog" href="/blog/feed.php?lang=' . $l . '">'
        . '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
        . '<link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,400..900&display=swap" rel="stylesheet">'
        . '<link rel="stylesheet" href="/assets/app.css?v=' . @filemtime(dirname(__DIR__) . '/assets/app.css') . '">'
        . '<link rel="stylesheet" href="/assets/blog.css?v=' . @filemtime(dirname(__DIR__) . '/assets/blog.css') . '">'
        . ($meta['head'] ?? '') . '</head><body class="blog">'
        . '<nav><a class="logo" href="' . $home . '"><svg width="30" height="30" viewBox="0 0 34 34" aria-hidden="true"><rect x="15" y="16" width="4" height="18" fill="#cfe5e6"/><rect x="2" y="2" width="30" height="18" rx="3" fill="#ffc93c"/><text x="17" y="15.5" text-anchor="middle" font-family="Archivo" font-weight="900" font-size="11" fill="#0f4c5c">PS</text></svg>Pit Stop Sessions</a>'
        . '<div class="links"><a href="' . $home . '#topics">' . ($fr ? 'Thèmes' : 'Topics') . '</a><a href="' . $home . '#sessions">' . ($fr ? 'Sessions ouvertes' : 'Open Sessions') . '</a>'
        . '<a href="' . $home . '#custom">' . ($fr ? 'Ta session' : 'Your Session') . '</a><a href="/blog/" aria-current="page">Blog</a>' . $acct . '</div>'
        . '<div class="lang">' . $langs . '</div></nav>'
        . '<main class="blogmain">' . $body . '</main>'
        . '<footer class="bfoot"><span>Pit Stop Sessions, Kuala Lumpur</span><span class="fl"><a href="https://www.instagram.com/pitstopsessions/" target="_blank" rel="noopener">' . $ig . ' @pitstopsessions</a><a href="mailto:contact@pitstopsessions.com">contact@pitstopsessions.com</a></span></footer>'
        . '<script>if("serviceWorker" in navigator)navigator.serviceWorker.register("/sw.js").catch(function(){});</script></body></html>';
}

// Admin sub-navigation shared by every admin page.
function admin_tabs(string $current): string
{
    $items = ['requests' => ['/admin/#requests', t('requests_short')], 'members' => ['/admin/#members', t('users')], 'blog' => ['/admin/blog/', 'Blog'], 'cats' => ['/admin/blog/categories.php', t('b_categories')]];
    $o = '<div class="atabs">';
    foreach ($items as $k => [$href, $label]) $o .= '<a href="' . $href . '"' . ($k === $current ? ' aria-current="page"' : '') . '>' . h($label) . '</a>';
    return $o . '</div>';
}
