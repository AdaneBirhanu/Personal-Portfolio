<?php

declare(strict_types=1);

/**
 * Copy this file to config.local.php and fill in your own values.
 * config.local.php is ignored by Git and must never be committed.
 */
return [
    'app' => [
        // Use 'development' locally (shows PHP errors) and 'production' on a live server.
        'env' => 'development',
        'timezone' => 'Africa/Addis_Ababa',
    ],
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'portfolio_db',
        'user' => 'portfolio_app',
        'pass' => 'change-this-password',
        'charset' => 'utf8mb4',
    ],
    'security' => [
        // Long random string used to hash visitor IP addresses.
        'ip_pepper' => 'change-this-to-a-long-random-string',
        'contact_rate_limit' => 3,
        'contact_rate_window_minutes' => 10,
        'login_max_attempts' => 5,
        'login_lockout_minutes' => 15,
        'admin_idle_timeout_minutes' => 30,
    ],
];
