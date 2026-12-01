<?php
// Save an edited copy as tip-config.php OUTSIDE the public document root.
return [
    'db_dsn' => 'mysql:host=localhost;dbname=YOUR_DATABASE;charset=utf8mb4',
    'db_user' => 'YOUR_DATABASE_USER',
    'db_password' => '',
    'rate_limit_key' => '', // Generate via PHP random_bytes(32), then bin2hex.
    'base_url' => 'https://YOUR-NGO-DOMAIN',
    'bank_enabled' => false,
    'bank_name' => '', 'bank_account_name' => '', 'bank_account_number' => '',
    'mpesa_enabled' => false, // Reserved: never enable until provider integration is verified.
];
