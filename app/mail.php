<?php
// Email through PHPMailer + Hostinger SMTP (contact@pitstopsessions.com).

require __DIR__ . '/lib/PHPMailer/Exception.php';
require __DIR__ . '/lib/PHPMailer/PHPMailer.php';
require __DIR__ . '/lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

function smtp_mailer(): PHPMailer
{
    $m = new PHPMailer(true);
    $m->isSMTP();
    $m->Host = cfg('smtp.host', 'smtp.hostinger.com');
    $m->Port = (int)cfg('smtp.port', 465);
    $m->SMTPSecure = cfg('smtp.secure', PHPMailer::ENCRYPTION_SMTPS);
    $m->SMTPAuth = true;
    $m->Username = cfg('smtp.user');
    $m->Password = cfg('smtp.pass');
    $m->CharSet = 'UTF-8';
    $m->setFrom(cfg('smtp.from', cfg('smtp.user')), cfg('smtp.from_name', 'Pit Stop Sessions'));
    return $m;
}

// Plain-text note to the site's own inbox, with Reply-To set to the visitor when they gave an email.
function send_notice(string $subject, string $text, ?string $replyTo = null): bool
{
    // Goes to every admin email from the config, plus notify_email if set.
    $to = array_values(array_unique(array_filter(array_map('norm_email', array_merge(
        (array)cfg('admin_emails', []),
        [(string)cfg('notify_email', '')]
    )))));
    if (!$to) $to = [(string)cfg('smtp.from', cfg('smtp.user'))];
    if ($log = cfg('mail_log')) {
        file_put_contents($log, 'TO: ' . implode(', ', $to) . "\nREPLY-TO: $replyTo\nSUBJECT: $subject\n$text\n----\n", FILE_APPEND);
        return true;
    }
    try {
        $m = smtp_mailer();
        foreach ($to as $addr) $m->addAddress($addr);
        if ($replyTo) $m->addReplyTo($replyTo);
        $m->Subject = $subject;
        $m->Body = $text;
        $m->send();
        return true;
    } catch (Throwable $e) {
        error_log('[pitstop] Notice email failed: ' . $e->getMessage() . ' / ' . (isset($m) ? $m->ErrorInfo : ''));
        return false;
    }
}

function send_mail(string $to, string $name, string $subject, string $text, string $link, string $button): bool
{
    $html = '<div style="font-family:Arial,sans-serif;font-size:16px;line-height:1.5;color:#10262d;max-width:520px">'
        . '<p style="font-weight:800;font-size:20px;color:#0f4c5c">Pit Stop Sessions</p>'
        . '<p>' . nl2br(h($text)) . '</p>'
        . '<p><a href="' . h($link) . '" style="display:inline-block;background:#ffc93c;color:#10262d;padding:12px 22px;border-radius:999px;text-decoration:none;font-weight:700">' . h($button) . '</a></p>'
        . '<p style="font-size:13px;color:#4a6168">' . h(t('mail_ignore')) . '<br>' . h($link) . '</p></div>';
    $plain = $text . "\n\n" . $link . "\n\n" . t('mail_ignore');

    // Test mode: write emails to a file instead of sending them.
    if ($log = cfg('mail_log')) {
        file_put_contents($log, "TO: $to\nSUBJECT: $subject\n$plain\n----\n", FILE_APPEND);
        return true;
    }

    try {
        $m = smtp_mailer();
        $m->addAddress($to, $name);
        $m->isHTML(true);
        $m->Subject = $subject;
        $m->Body = $html;
        $m->AltBody = $plain;
        $m->send();
        return true;
    } catch (Throwable $e) {
        error_log('Mail error: ' . $e->getMessage());
        return false;
    }
}
