<?php
// Email through PHPMailer + Hostinger SMTP (contact@pitstopsessions.com).

require __DIR__ . '/lib/PHPMailer/Exception.php';
require __DIR__ . '/lib/PHPMailer/PHPMailer.php';
require __DIR__ . '/lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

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

    $m = new PHPMailer(true);
    try {
        $m->isSMTP();
        $m->Host = cfg('smtp.host', 'smtp.hostinger.com');
        $m->Port = (int)cfg('smtp.port', 465);
        $m->SMTPSecure = cfg('smtp.secure', PHPMailer::ENCRYPTION_SMTPS);
        $m->SMTPAuth = true;
        $m->Username = cfg('smtp.user');
        $m->Password = cfg('smtp.pass');
        $m->CharSet = 'UTF-8';
        $m->setFrom(cfg('smtp.from', cfg('smtp.user')), cfg('smtp.from_name', 'Pit Stop Sessions'));
        $m->addAddress($to, $name);
        $m->isHTML(true);
        $m->Subject = $subject;
        $m->Body = $html;
        $m->AltBody = $plain;
        $m->send();
        return true;
    } catch (Throwable $e) {
        error_log('Mail error: ' . $m->ErrorInfo);
        return false;
    }
}
