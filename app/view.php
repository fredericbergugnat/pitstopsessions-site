<?php
// Page layout shared by the member area.

function h(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function lang_link(string $l): string
{
    $q = $_GET;
    $q['lang'] = $l;
    return h(strtok($_SERVER['REQUEST_URI'] ?? '/', '?') . '?' . http_build_query($q));
}

function page(string $title, string $body, bool $wide = false): void
{
    $u = current_user();
    $l = lang();
    $nav = '';
    if ($u) {
        $nav .= '<a href="/account/">' . h(t('account')) . '</a>';
        if ($u['role'] === 'admin') $nav .= '<a href="/admin/">' . h(t('admin')) . '</a>';
        $nav .= '<form method="post" action="/logout.php">' . csrf_field() . '<button class="link" type="submit">' . h(t('logout')) . '</button></form>';
    } else {
        $nav .= '<a href="/login.php">' . h(t('login')) . '</a>';
    }
    $langs = '<a href="' . lang_link('en') . '"' . ($l === 'en' ? ' aria-current="true"' : '') . '>EN</a><a href="' . lang_link('fr') . '"' . ($l === 'fr' ? ' aria-current="true"' : '') . '>FR</a>';
    echo '<!DOCTYPE html><html lang="' . $l . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex"><title>' . h($title) . ' | Pit Stop Sessions</title>'
        . '<meta name="theme-color" content="#0f4c5c"><link rel="icon" href="/favicon.ico" sizes="48x48"><link rel="icon" type="image/png" sizes="32x32" href="/assets/icons/icon-32.png"><link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png"><link rel="manifest" href="/manifest.webmanifest"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="Pit Stop">'
        . '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
        . '<link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,400..900&display=swap" rel="stylesheet">'
        . '<link rel="stylesheet" href="/assets/app.css?v=' . @filemtime(dirname(__DIR__) . '/assets/app.css') . '"></head><body>'
        . '<nav><a class="logo" href="' . ($l === 'fr' ? '/fr/' : '/') . '"><svg width="30" height="30" viewBox="0 0 34 34" aria-hidden="true"><rect x="15" y="16" width="4" height="18" fill="#cfe5e6"/><rect x="2" y="2" width="30" height="18" rx="3" fill="#ffc93c"/><text x="17" y="15.5" text-anchor="middle" font-family="Archivo" font-weight="900" font-size="11" fill="#0f4c5c">PS</text></svg>Pit Stop Sessions</a>'
        . '<div class="links">' . $nav . '</div><div class="lang">' . $langs . '</div></nav>'
        . '<main class="' . ($wide ? 'wide' : 'card') . '">' . $body . '</main><script>if("serviceWorker" in navigator)navigator.serviceWorker.register("/sw.js").catch(function(){});</script></body></html>';
}

function avatar(array $u): string
{
    $initial = h(mb_strtoupper(mb_substr($u['name'] ?: $u['email'], 0, 1)));
    if (!$u['avatar_url']) return '<span class="avatar">' . $initial . '</span>';
    return '<span class="avatar">' . $initial . '<img src="' . h($u['avatar_url']) . '" alt="" referrerpolicy="no-referrer" onerror="this.remove()"></span>';
}

function alert(?string $msg, string $kind = 'err'): string
{
    return $msg ? '<p class="alert ' . $kind . '" role="alert">' . h($msg) . '</p>' : '';
}

function google_button(): string
{
    if (!cfg('google.client_id')) return '';
    return '<a class="google" href="/google.php"><svg width="20" height="20" viewBox="0 0 48 48" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/><path fill="#FF3D00" d="m6.3 14.7 6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/></svg>'
        . h(t('google')) . '</a><p class="or">' . h(t('or')) . '</p>';
}
