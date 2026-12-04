<?php
// Copy this file to config/config.php and fill in your values.
// config/config.php is git-ignored so real passwords never reach GitHub.
return [
    'db' => [
        'dsn'      => 'mysql:host=127.0.0.1;port=3306;dbname=poke_team_builder;charset=utf8mb4',
        'user'     => 'ptb_app',
        'password' => 'change-me',
    ],
    // URL path the public/ folder is served from. '' when public/ is the web root,
    // or e.g. '/teambuilder' if the site lives in a subfolder.
    'base_url' => '',
    // true on your laptop, false on the AWS server (hides PHP errors from visitors).
    'debug' => false,
];
