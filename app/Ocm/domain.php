<?php
// OCM domain layer: DB access, auth, roles (v1 db.php/auth.php adapted to Laravel).

use Illuminate\Support\Facades\DB;

function pdo(): PDO { return DB::connection()->getPdo(); }
function db_driver(): string { return DB::connection()->getDriverName(); }
function now_str(): string { return date('Y-m-d H:i:s'); }

function current_user(): ?array {
    static $cache = [];
    $id = session('ocm_uid');
    if (!$id) return null;
    $id = (int)$id;
    if (array_key_exists($id, $cache)) return $cache[$id];
    $st = pdo()->prepare("SELECT * FROM users WHERE id = ?");
    $st->execute([$id]);
    $user = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    if (!$user) session()->forget('ocm_uid');
    return $cache[$id] = $user;
}

function attempt_login(string $email, string $password): bool {
    $st = pdo()->prepare("SELECT * FROM users WHERE email = ?");
    $st->execute([strtolower(trim($email))]);
    $u = $st->fetch(PDO::FETCH_ASSOC);
    if (!$u || !password_verify($password, $u['password_hash'])) return false;
    session()->regenerate();
    session(['ocm_uid' => (int)$u['id']]);
    return true;
}

function logout(): void {
    session()->forget('ocm_uid');
    session()->invalidate();
    session()->regenerateToken();
}

function require_login(): array {
    $u = current_user();
    if (!$u) {
        flash('error', 'Please log in to continue.');
        ocm_redirect('/login');
    }
    return $u;
}

function require_role(string ...$roles): array {
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        render('Not allowed', ocm_view('error', ['code' => 403, 'message' => 'This page is not available for your account type.']));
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
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

function create_user(PDO $db, string $role, string $first, string $last, string $email, string $password, array $extra = []): int {
    $st = $db->prepare("INSERT INTO users (role, first_name, last_name, email, password_hash, dob, gender, phone, address, created_at)
        VALUES (?,?,?,?,?,?,?,?,?,?)");
    $st->execute([
        $role, $first, $last, strtolower(trim($email)), password_hash($password, PASSWORD_DEFAULT),
        ($extra['dob'] ?? '') !== '' ? $extra['dob'] : null,
        ($extra['gender'] ?? '') !== '' ? $extra['gender'] : null,
        ($extra['phone'] ?? '') !== '' ? $extra['phone'] : null,
        ($extra['address'] ?? '') !== '' ? $extra['address'] : null,
        now_str(),
    ]);
    return (int)$db->lastInsertId();
}

function make_slots(PDO $db, int $doctorId, string $date, string $from, string $to, int $minutes = 30): int {
    $st = $db->prepare("INSERT INTO availabilities (doctor_id, date, start_time, end_time) VALUES (?,?,?,?)");
    $t = strtotime("$date $from"); $end = strtotime("$date $to"); $n = 0;
    while ($t + $minutes * 60 <= $end) {
        $s = date('H:i', $t); $e = date('H:i', $t + $minutes * 60);
        try { $st->execute([$doctorId, $date, $s, $e]); $n++; } catch (PDOException $ex) { /* duplicate slot: skip */ }
        $t += $minutes * 60;
    }
    return $n;
}
