<?php
declare(strict_types=1);

function nav_items(string $role): array
{
    $items = [
        'admin' => [
            'dashboard' => ['Dashboard', 'dashboard.php'],
            'chickens' => ['Chicken Records', 'chickens.php'],
            'pedigree' => ['Pedigree', 'pedigree.php'],
            'breeding' => ['Breeding', 'breeding.php'],
            'chicks' => ['Hatch & Chicks', 'chicks.php'],
            'care' => ['Care Records', 'care.php'],
            'health' => ['Health Records', 'health.php'],
            'vaccinations' => ['Vaccinations', 'vaccinations.php'],
            'banding' => ['Wingband Maintenance', 'banding.php'],
            'inventory' => ['Inventory', 'inventory.php'],
            'sales' => ['Sales', 'sales.php'],
            'customers' => ['Customers', 'customers.php'],
            'reports' => ['Reports', 'reports.php'],
            'users' => ['Users & Roles', 'users.php'],
            'settings' => ['Settings', 'settings.php'],
            'archive' => ['Archive', 'archive.php'],
            'notifications' => ['Notifications', 'notifications.php'],
            'backup' => ['Backup', 'backup.php'],
        ],
        'staff' => [
            'dashboard' => ['Dashboard', 'dashboard.php'],
            'chickens' => ['Chicken Records', 'chickens.php'],
            'pedigree' => ['Pedigree', 'pedigree.php'],
            'breeding' => ['Breeding', 'breeding.php'],
            'chicks' => ['Hatch & Chicks', 'chicks.php'],
            'inventory' => ['Inventory', 'inventory.php'],
            'notifications' => ['Notifications', 'notifications.php'],
        ],
        'employee_manager' => [
            'dashboard' => ['Dashboard', 'dashboard.php'],
            'users' => ['Employee Accounts', 'employees.php'],
        ],
        'caretaker' => [
            'dashboard' => ['Dashboard', 'dashboard.php'],
            'chickens' => ['Chicken Records', 'chickens.php'],
            'care' => ['Daily Care Records', 'care.php'],
        ],
        'hatchery_technician' => [
            'dashboard' => ['Dashboard', 'dashboard.php'],
            'chickens' => ['Chicken Records', 'chickens.php'],
            'pedigree' => ['Pedigree', 'pedigree.php'],
            'breeding' => ['Breeding Pairs', 'breeding.php'],
            'chicks' => ['Hatch & Chicks', 'chicks.php'],
        ],
        'inventory_feed_clerk' => [
            'dashboard' => ['Dashboard', 'dashboard.php'],
            'inventory' => ['Inventory and Feed', 'inventory.php'],
            'notifications' => ['Stock Alerts', 'notifications.php'],
        ],
        'customer_support' => [
            'dashboard' => ['Dashboard', 'dashboard.php'],
            'chickens' => ['Chicken Availability', 'chickens.php'],
            'customers' => ['Customers', 'customers.php'],
        ],
        'wingband_maintenance' => [
            'dashboard' => ['Dashboard', 'dashboard.php'],
            'chickens' => ['Chicken Records', 'chickens.php'],
            'banding' => ['Wingband Maintenance', 'banding.php'],
        ],
        'guest' => [
            'dashboard' => ['Dashboard', 'dashboard.php'],
            'chickens' => ['Chicken Records', 'chickens.php'],
            'pedigree' => ['Pedigree', 'pedigree.php'],
        ],
        'veterinarian' => [
            'dashboard' => ['Dashboard', 'dashboard.php'],
            'chickens' => ['Chicken Records', 'chickens.php'],
            'health' => ['Health Records', 'health.php'],
            'vaccinations' => ['Vaccinations', 'vaccinations.php'],
        ],
    ];
    return $items[$role] ?? [];
}

function render_header(string $title, string $role, string $active): void
{
    $user = current_user();
    $folder = 'roles/' . role_directory($role);
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
        <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
    </head>
    <body>
    <div class="app-shell">
        <aside class="sidebar" id="role-sidebar" aria-label="Role navigation">
            <a class="sidebar-brand" href="<?= e(app_url($folder . '/dashboard.php')) ?>">
                <span class="brand-mark">LP</span>
                <span><strong>Livestock</strong><small>Pedigree System</small></span>
            </a>
            <nav aria-label="Role modules">
                <?php foreach (nav_items($role) as $key => [$label, $file]): ?>
                    <a class="<?= $active === $key ? 'active' : '' ?>" href="<?= e($file) ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="sidebar-user">
                <span><?= e($user['name'] ?? '') ?></span>
                <small><?= e(role_label($role)) ?></small>
                <a href="<?= e(app_url('auth.php')) ?>?logout=1">Log out</a>
            </div>
        </aside>
        <button class="sidebar-overlay" type="button" aria-label="Close navigation" tabindex="-1" hidden></button>
        <main class="content" id="main-content">
            <header class="topbar">
                <button class="menu-toggle" type="button" aria-label="Open navigation" aria-controls="role-sidebar" aria-expanded="false">
                    <span aria-hidden="true">☰</span>
                </button>
                <div>
                    <small>Welcome back</small>
                    <h1><?= e($title) ?></h1>
                </div>
                <span class="role-pill"><?= e(role_label($role)) ?></span>
            </header>
            <?php $flash = consume_flash(); ?>
            <?php if ($flash): ?>
                <div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>
    <?php
}

function render_footer(): void
{
    ?>
        </main>
    </div>
    <script src="<?= e(app_url('assets/js/app.js')) ?>"></script>
    </body>
    </html>
    <?php
}
