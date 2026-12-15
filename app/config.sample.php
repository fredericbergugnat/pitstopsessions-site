<?php
// Copy this file to the server as pitstop-config.php, ONE LEVEL ABOVE public_html
// (for example /home/uXXXX/domains/pitstopsessions.com/pitstop-config.php),
// then fill in the values. Never commit the real file.
return [
    'base_url' => 'https://pitstopsessions.com',

    // hPanel > Databases > MySQL: database name, user and password.
    'db' => [
        'dsn' => 'mysql:host=localhost;dbname=u000000000_pitstop;charset=utf8mb4',
        'user' => 'u000000000_pitstop',
        'pass' => 'CHANGE_ME',
    ],

    // Accounts with these emails are admins.
    'admin_emails' => ['you@example.com'],

    // hPanel > Emails: the contact@ mailbox password.
    'smtp' => [
        'host' => 'smtp.hostinger.com',
        'port' => 465,
        'secure' => 'ssl',
        'user' => 'contact@pitstopsessions.com',
        'pass' => 'CHANGE_ME',
        'from' => 'contact@pitstopsessions.com',
        'from_name' => 'Pit Stop Sessions',
    ],

    // Where homepage form messages go (optional, defaults to smtp.from).
    'notify_email' => 'contact@pitstopsessions.com',

    // Google Cloud Console > APIs & Services > Credentials > OAuth client ID (Web application).
    // Leave client_id empty to hide the Google button.
    'google' => [
        'client_id' => '',
        'client_secret' => '',
    ],

    'debug' => false,
];
