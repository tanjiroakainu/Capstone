<?php
declare(strict_types=1);

$targetPath = $argv[1] ?? '';
if ($targetPath === '') {
    fwrite(STDERR, "A store file path is required.\n");
    exit(1);
}

$name = trim((string) getenv('ADMIN_NAME'));
$username = trim((string) getenv('ADMIN_USERNAME'));
$email = trim((string) getenv('ADMIN_EMAIL'));
$password = (string) getenv('ADMIN_PASSWORD');

if ($name === '' || $username === '' || $email === '' || strlen($password) < 12) {
    fwrite(STDERR, "Set ADMIN_NAME, ADMIN_USERNAME, ADMIN_EMAIL, and an ADMIN_PASSWORD of at least 12 characters before first startup.\n");
    exit(1);
}
if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    fwrite(STDERR, "ADMIN_EMAIL must be a valid email address.\n");
    exit(1);
}

$data = [
    'users' => [[
        'id' => 'USR-001',
        'name' => $name,
        'username' => $username,
        'email' => $email,
        'role' => 'admin',
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    ]],
    'chickens' => [],
    'breeding' => [],
    'hatches' => [],
    'health_records' => [],
    'vaccinations' => [],
    'care_records' => [],
    'banding_records' => [],
    'inventory' => [],
    'sales' => [],
    'customers' => [],
    'settings' => [],
    'audit' => [],
    'backups' => [],
];

$json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
if (file_put_contents($targetPath, $json . PHP_EOL, LOCK_EX) === false) {
    fwrite(STDERR, "Unable to initialize the application data store.\n");
    exit(1);
}
