<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

define('BASE_PATH', __DIR__);
define('DATA_FILE', BASE_PATH . '/data/store.json');
define('APP_NAME', 'Livestock Pedigree System');

function app_url(string $path = ''): string
{
    $root = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    $root = preg_replace('~/roles/[^/]+$~', '', $root) ?: '/';
    $root = preg_replace('~/(admin|staff|farm_staff|employee_manager|caretaker|veterinarian|hatchery_technician|inventory_feed_clerk|customer_support|wingband_maintenance|guest)$~', '', $root) ?: '/';
    if ($root === '') {
        $root = '/';
    }
    return rtrim($root, '/') . '/' . ltrim($path, '/');
}
