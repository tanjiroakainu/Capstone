<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$dataDirectory = dirname(DATA_FILE);
$storeContents = is_file(DATA_FILE) ? file_get_contents(DATA_FILE) : false;
$store = is_string($storeContents) ? json_decode($storeContents, true) : null;

if (!is_writable($dataDirectory) || !is_writable(DATA_FILE) || !is_array($store)) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo "unhealthy\n";
    exit;
}

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
echo "ok\n";
