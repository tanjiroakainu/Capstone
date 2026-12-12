<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $data = load_data();
    $users = $data['users'] ?? [];
    $user = null;

    foreach ($users as $candidate) {
        if (strcasecmp((string) $candidate['username'], $identifier) === 0 || strcasecmp((string) $candidate['email'], $identifier) === 0) {
            $user = $candidate;
            break;
        }
    }

    if ($user && password_verify($password, (string) $user['password_hash'])) {
        $_SESSION['user'] = [
            'id' => $user['id'],
            'name' => $user['name'],
            'username' => $user['username'],
            'role' => $user['role'],
        ];
        audit('login', 'Successful login');
        redirect(role_home($user['role']));
    }

    $_SESSION['login_attempts'] = (int) ($_SESSION['login_attempts'] ?? 0) + 1;
    flash('The username/email or password is incorrect.', 'error');
    redirect(app_url('login.php'));
}

if (isset($_GET['logout'])) {
    audit('logout', 'User logged out');
    session_destroy();
    header('Location: ' . app_url('index.php'));
    exit;
}
