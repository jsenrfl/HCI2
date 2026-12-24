<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';

return [
    'name' => getenv('APP_NAME') ?: 'Summerly',
    'environment' => getenv('APP_ENV') ?: 'local',
    'debug' => filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN),
    'url' => rtrim(getenv('APP_URL') ?: 'http://localhost/myproject', '/'),
    'timezone' => 'Asia/Manila',
];
