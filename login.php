<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

if (current_user()) {
    redirect(role_home(current_user()['role']));
}

$flash = consume_flash();
$showDemoAccess = strtolower((string) getenv('APP_ENV')) !== 'production';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(APP_NAME) ?> | Login</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
    <main class="login-shell">
        <section class="login-brand">
            <a class="login-home-link" href="index.php">← Back to system overview</a>
            <span class="brand-mark">LP</span>
            <h1>Livestock Pedigree System</h1>
            <p>Sign in to access the dashboard and modules assigned to your role.</p>
            <ul>
                <li>Administrator: full system access</li>
                <li>Employee Manager: non-admin employee accounts</li>
                <li>Caretaker: daily chicken care records</li>
                <li>Veterinarian: health and vaccination records</li>
                <li>Hatchery Technician: breeding, hatch, and chick records</li>
                <li>Inventory and Feed Clerk: stock and feed management</li>
                <li>Customer Support: customers and chicken availability</li>
                <li>Wingband Installer / Maintenance: band records and maintenance</li>
                <li>Farm Staff: daily farm record access</li>
                <li>Guest: read-only access</li>
            </ul>
        </section>
        <section class="login-card">
            <h2>Welcome back</h2>
            <p>Sign in with your username or email.</p>
            <?php if ($flash): ?>
                <div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>
            <form method="post" action="auth.php" class="stack-form">
                <label>Username or email
                    <input type="text" name="identifier" autocomplete="username" required>
                </label>
                <label>Password
                    <input type="password" name="password" autocomplete="current-password" required>
                </label>
                <button class="btn primary" type="submit">Sign in</button>
            </form>
            <?php if ($showDemoAccess): ?>
            <div class="demo-accounts">
                <div class="demo-accounts-heading">
                    <strong>Quick access</strong>
                    <span>Sign in directly with a demo role</span>
                </div>
                <div class="quick-access-grid">
                    <?php foreach (demo_login_accounts() as $account): ?>
                        <form method="post" action="auth.php" class="quick-access-form">
                            <input type="hidden" name="identifier" value="<?= e($account['username']) ?>">
                            <input type="hidden" name="password" value="password">
                            <button class="quick-access-button" type="submit" aria-label="Sign in as <?= e(role_label($account['role'])) ?>">
                                <span><?= e(role_label($account['role'])) ?></span>
                                <small><?= e($account['username']) ?></small>
                            </button>
                        </form>
                    <?php endforeach; ?>
                </div>
                <p class="demo-password-note">Demo password: <strong>password</strong></p>
            </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
