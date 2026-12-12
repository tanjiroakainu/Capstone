<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function load_data(): array
{
    if (!is_file(DATA_FILE)) {
        return ['users' => [], 'chickens' => [], 'breeding' => [], 'hatches' => [], 'inventory' => [], 'sales' => [], 'customers' => [], 'settings' => [], 'audit' => [], 'backups' => [], 'health_records' => [], 'vaccinations' => [], 'care_records' => [], 'banding_records' => []];
    }
    $json = file_get_contents(DATA_FILE);
    $data = json_decode($json ?: '', true);
    $data = is_array($data) ? $data : [];
    $data['health_records'] = is_array($data['health_records'] ?? null) ? $data['health_records'] : [];
    $data['vaccinations'] = is_array($data['vaccinations'] ?? null) ? $data['vaccinations'] : [];
    $data['care_records'] = is_array($data['care_records'] ?? null) ? $data['care_records'] : [];
    $data['banding_records'] = is_array($data['banding_records'] ?? null) ? $data['banding_records'] : [];
    return $data;
}

function save_data(array $data): void
{
    if (!is_dir(dirname(DATA_FILE))) {
        mkdir(dirname(DATA_FILE), 0777, true);
    }
    file_put_contents(DATA_FILE, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!current_user()) {
        header('Location: ' . app_url('login.php'));
        exit;
    }
}

function role_directory(string $role): string
{
    return [
        'admin' => 'admin',
        'staff' => 'farm_staff',
        'employee_manager' => 'employee_manager',
        'caretaker' => 'caretaker',
        'veterinarian' => 'veterinarian',
        'hatchery_technician' => 'hatchery_technician',
        'inventory_feed_clerk' => 'inventory_feed_clerk',
        'customer_support' => 'customer_support',
        'wingband_maintenance' => 'wingband_maintenance',
        'guest' => 'guest',
    ][$role] ?? '';
}

function role_label(string $role): string
{
    return [
        'admin' => 'Administrator',
        'staff' => 'Farm Staff',
        'employee_manager' => 'Employee Manager',
        'caretaker' => 'Caretaker',
        'veterinarian' => 'Veterinarian',
        'hatchery_technician' => 'Hatchery Technician',
        'inventory_feed_clerk' => 'Inventory and Feed Clerk',
        'customer_support' => 'Customer Support',
        'wingband_maintenance' => 'Wingband Installer / Maintenance',
        'guest' => 'Guest',
    ][$role] ?? 'Unknown role';
}

function demo_login_accounts(): array
{
    return [
        ['username' => 'admin', 'role' => 'admin'],
        ['username' => 'employee', 'role' => 'employee_manager'],
        ['username' => 'caretaker', 'role' => 'caretaker'],
        ['username' => 'vet', 'role' => 'veterinarian'],
        ['username' => 'hatchery', 'role' => 'hatchery_technician'],
        ['username' => 'inventory', 'role' => 'inventory_feed_clerk'],
        ['username' => 'support', 'role' => 'customer_support'],
        ['username' => 'banding', 'role' => 'wingband_maintenance'],
        ['username' => 'staff', 'role' => 'staff'],
        ['username' => 'guest', 'role' => 'guest'],
    ];
}

function role_can_write_module(string $role, string $module): bool
{
    $writableModules = [
        'admin' => ['chickens', 'breeding', 'chicks', 'inventory', 'sales', 'customers', 'users', 'settings', 'archive', 'backup', 'health', 'vaccinations', 'care', 'banding'],
        'staff' => ['chickens', 'breeding', 'chicks', 'inventory'],
        'employee_manager' => ['users'],
        'caretaker' => ['care'],
        'veterinarian' => ['health', 'vaccinations'],
        'hatchery_technician' => ['chicks'],
        'inventory_feed_clerk' => ['inventory'],
        'customer_support' => ['customers'],
        'wingband_maintenance' => ['banding'],
    ];
    return in_array($module, $writableModules[$role] ?? [], true);
}

function require_role(array $roles): void
{
    require_login();
    $user = current_user();
    if (!$user || !in_array($user['role'], $roles, true)) {
        http_response_code(403);
        echo '<!doctype html><html><head><meta charset="utf-8"><title>Access denied</title></head><body><h1>Access denied</h1><p>Your role cannot open this page.</p><a href="' . app_url('index.php') . '">Return to home</a></body></html>';
        exit;
    }
}

function role_home(string $role): string
{
    $directory = role_directory($role);
    return $directory === '' ? app_url('index.php') : app_url('roles/' . $directory . '/dashboard.php');
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function consume_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

function audit(string $action, string $details = ''): void
{
    $data = load_data();
    $data['audit'][] = [
        'id' => 'AUD-' . time() . '-' . random_int(100, 999),
        'user' => current_user()['name'] ?? 'System',
        'role' => current_user()['role'] ?? 'system',
        'action' => $action,
        'details' => $details,
        'created_at' => date('Y-m-d H:i:s'),
    ];
    save_data($data);
}

function next_id(string $prefix, array $records): string
{
    $numbers = [];
    foreach ($records as $record) {
        if (preg_match('/(\d+)$/', (string) ($record['id'] ?? ''), $match)) {
            $numbers[] = (int) $match[1];
        }
    }
    return $prefix . '-' . str_pad((string) (max($numbers ?: [0]) + 1), 4, '0', STR_PAD_LEFT);
}

function data_value(array $record, string $key, string $default = ''): string
{
    return (string) ($record[$key] ?? $default);
}
