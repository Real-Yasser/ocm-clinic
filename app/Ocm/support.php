<?php
// OCM support layer: v1 helpers adapted to Laravel (sessions, responses via exceptions).

use Illuminate\Http\Exceptions\HttpResponseException;

class OcmDomainException extends \Exception {}

function h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function ocm_redirect(string $path): never {
    throw new HttpResponseException(response()->redirectTo(url($path)));
}

function is_post(): bool { return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }

function get_in(string $key, string $default = ''): string { return trim((string)($_GET[$key] ?? $default)); }
function post_in(string $key, string $default = ''): string { return trim((string)($_POST[$key] ?? $default)); }

function flash(string $type, string $msg): void { session()->push('flash', ['type' => $type, 'msg' => $msg]); }
function flashes(): array { return session()->pull('flash', []); }

// Accepts Laravel's _token (forms/JS) or the legacy csrf field name.
function verify_csrf(?string $token = null): void {
    $given = $token ?? (string)($_POST['_token'] ?? $_POST['csrf'] ?? '');
    if (!hash_equals((string)session()->token(), $given)) {
        throw new HttpResponseException(response('Session expired. Please go back and try again.', 419));
    }
}

// Render a leaf view to string (v1 view()).
function ocm_view(string $name, array $vars = []): string {
    return view()->make(str_replace('/', '.', $name), $vars)->render();
}

// v1 render(): layout by role, flash pull, Arabic post-translation; ends the request.
function render(string $title, string $content, array $vars = []): never {
    $user = current_user();
    $flashList = flashes();
    $layout = (($user['role'] ?? '') === 'doctor' ? 'layout_doctor' : 'layout');
    $html = view()->make($layout, array_merge($vars, ['title' => $title, 'content' => $content, 'user' => $user, 'flashList' => $flashList]))->render();
    throw new HttpResponseException(response(lang() === 'ar' ? ar_translate($html) : $html));
}

function not_found(string $msg = 'Page not found.'): never {
    http_response_code(404);
    render('Not found', ocm_view('error', ['code' => 404, 'message' => $msg]));
}

function valid_date(string $d): bool {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) return false;
    $t = strtotime($d);
    return $t !== false && date('Y-m-d', $t) === $d;
}

function valid_time(string $t): bool { return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t); }

function fmt_date(string $d): string { return date('D, j M Y', strtotime($d)); }
function fmt_dt(string $d): string { return date('j M Y, H:i', strtotime($d)); }

function ar_first_letter(string $name): string {
    $n = preg_replace('/^(ال|أبو |ابو )/u', '', trim(ar_text_plain($name)));
    return mb_substr($n, 0, 1);
}

// Display name, translated to Arabic when the site language is Arabic (for JSON/JS-rendered text).
function person_name(string $first, string $last, bool $doctor = false): string {
    if (lang() === 'ar') return ($doctor ? 'د. ' : '') . trim(ar_text_plain($first)) . ' ' . trim(ar_text_plain($last));
    return ($doctor ? 'Dr. ' : '') . $first . ' ' . $last;
}

function initials(string $first, string $last): string {
    if (lang() === 'ar') return ar_first_letter($first) . ar_first_letter($last);
    return mb_strtoupper(mb_substr($first, 0, 1) . mb_substr($last, 0, 1));
}

// "Omar K." in English, "عمر خ." in Arabic (translated first name + first letter of translated family name).
function short_name(string $first, string $last): string {
    if (lang() === 'ar') return trim(ar_text_plain($first)) . ' ' . ar_first_letter($last) . '.';
    return $first . ' ' . mb_substr($last, 0, 1) . '.';
}

function send_mail(string $to, string $subject, string $body): bool {
    if (!config('ocm.mail_enabled', false)) return false;
    $headers = "From: " . config('ocm.mail_from', 'no-reply@ocm.clinic') . "\r\nContent-Type: text/plain; charset=UTF-8\r\n";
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

function json_out($data, int $code = 200): never {
    throw new HttpResponseException(response()->json($data, $code));
}

function bad(string $msg): void { flash('error', $msg); }
function ok(string $msg): void { flash('ok', $msg); }

// Current request path relative to the app root (used for nav active states).
function ocm_path(): string {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    return '/' . trim((string)$path, '/');
}
