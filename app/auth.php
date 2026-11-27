<?php
// Authentication and authorization for OCM.

function current_user(): ?array {
    static $cache = [];
    $id = $_SESSION['uid'] ?? null;
    if (!$id) return null;
    $id = (int)$id;
    if (array_key_exists($id, $cache)) return $cache[$id];
    $st = pdo()->prepare("SELECT * FROM users WHERE id = ?");
    $st->execute([$id]);
    $user = $st->fetch() ?: null;
    if (!$user) unset($_SESSION['uid']);
    return $cache[$id] = $user;
}

function attempt_login(string $email, string $password): bool {
    $st = pdo()->prepare("SELECT * FROM users WHERE email = ?");
    $st->execute([strtolower(trim($email))]);
    $u = $st->fetch();
    if (!$u || !password_verify($password, $u['password_hash'])) return false;
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    return true;
}

function logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool)$p['secure'], (bool)$p['httponly']);
    }
    session_destroy();
}

function require_login(): array {
    $u = current_user();
    if (!$u) {
        flash('error', 'Please log in to continue.');
        redirect('/login');
    }
    return $u;
}

function require_role(string ...$roles): array {
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        render('Not allowed', view('error', ['code' => 403, 'message' => 'This page is not available for your account type.']));
        exit;
    }
    return $u;
}

function home_for(array $u): string {
    return match ($u['role']) {
        'admin' => '/admin',
        'doctor' => '/doctor',
        default => '/dashboard',
    };
}

function doctor_profile(int $userId): ?array {
    $st = pdo()->prepare("SELECT dp.*, d.name AS department FROM doctor_profiles dp
        LEFT JOIN departments d ON d.id = dp.department_id WHERE dp.user_id = ?");
    $st->execute([$userId]);
    return $st->fetch() ?: null;
}
