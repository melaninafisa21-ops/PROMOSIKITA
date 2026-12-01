<?php

$configValue = static function ($name, $fallback) {
    $value = getenv($name);
    return $value === false ? $fallback : $value;
};

define('DB_HOST', $configValue('PROMOSIKITA_DB_HOST', 'localhost'));
define('DB_USER', $configValue('PROMOSIKITA_DB_USER', 'root'));
define('DB_PASS', $configValue('PROMOSIKITA_DB_PASS', ''));
define('DB_NAME', $configValue('PROMOSIKITA_DB_NAME', 'promosikita'));
define('DB_PORT', (int) $configValue('PROMOSIKITA_DB_PORT', '3306'));
