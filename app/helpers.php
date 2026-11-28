<?php
// Small helpers used across OCM.

function h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function url(string $path = '/'): string {
    $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');
    return ($base === '' || $base === '/') ? $path : $base . $path;
}

function redirect(string $path): void {
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }

function get_in(string $key, string $default = ''): string { return trim((string)($_GET[$key] ?? $default)); }
function post_in(string $key, string $default = ''): string { return trim((string)($_POST[$key] ?? $default)); }

function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function verify_csrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        exit('Session expired. Please go back and try again.');
    }
}

function view(string $name, array $vars = []): string {
    extract($vars, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/views/' . $name . '.php';
    return (string)ob_get_clean();
}

function render(string $title, string $content, array $vars = []): void {
    $user = current_user();
    $flashList = flashes();
    extract($vars, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/views/' . (($user['role'] ?? '') === 'doctor' ? 'layout_doctor' : 'layout') . '.php';
    $html = (string)ob_get_clean();
    echo lang() === 'ar' ? ar_translate($html) : $html;
}

function valid_date(string $d): bool {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) return false;
    $t = strtotime($d);
    return $t !== false && date('Y-m-d', $t) === $d;
}

function valid_time(string $t): bool { return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t); }

function fmt_date(string $d): string { return date('D, j M Y', strtotime($d)); }
function fmt_dt(string $d): string { return date('j M Y, H:i', strtotime($d)); }

function initials(string $first, string $last): string {
    return mb_strtoupper(mb_substr($first, 0, 1) . mb_substr($last, 0, 1));
}

function send_mail(string $to, string $subject, string $body): bool {
    if (!MAIL_ENABLED) return false;
    $headers = "From: " . MAIL_FROM . "\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    return @mail($to, $subject, $body, $headers);
}

function booking_ref(PDO $db): string {
    do {
        $ref = 'OCM-' . strtoupper(bin2hex(random_bytes(3)));
        $st = $db->prepare("SELECT COUNT(*) FROM appointments WHERE ref = ?");
        $st->execute([$ref]);
    } while ((int)$st->fetchColumn() > 0);
    return $ref;
}

function json_out($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function bad(string $msg): void { flash('error', $msg); }
function ok(string $msg): void { flash('ok', $msg); }
