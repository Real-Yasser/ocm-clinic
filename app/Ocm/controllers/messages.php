<?php
// Messaging between patients, doctors and the clinic admin.
// Admin side is treated as one shared inbox: every admin sees the conversations of the "Clinic Admin" contact.

function msg_admin_ids(): array {
    static $ids = null;
    if ($ids === null) $ids = array_map('intval', pdo()->query("SELECT id FROM users WHERE role='admin' ORDER BY id")->fetchAll(PDO::FETCH_COLUMN));
    return $ids;
}

// The ids that count as "me" / "them" for a user id (admins act as one party).
function msg_party(array $user): array { return $user['role'] === 'admin' ? msg_admin_ids() : [(int)$user['id']]; }

function msg_load_user(int $id): ?array {
    $st = pdo()->prepare("SELECT id, role, first_name, last_name FROM users WHERE id = ?");
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

// Key used in URLs for the counterpart: admins are always the first admin id.
function msg_key(array $other): int { return $other['role'] === 'admin' ? (msg_admin_ids()[0] ?? (int)$other['id']) : (int)$other['id']; }

function msg_name(array $o): string {
    if ($o['role'] === 'admin') return cb_t('Clinic Admin', 'إدارة العيادة');
    return ($o['role'] === 'doctor' ? 'Dr. ' : '') . $o['first_name'] . ' ' . $o['last_name'];
}

function msg_role_label(string $role): string {
    return match ($role) { 'doctor' => cb_t('Doctor', 'طبيب'), 'admin' => cb_t('Admin', 'الإدارة'), default => cb_t('Patient', 'مريض') };
}

function msg_have_appointment(int $a, int $b): bool {
    $st = pdo()->prepare("SELECT COUNT(*) FROM appointments WHERE (patient_id = ? AND doctor_id = ?) OR (patient_id = ? AND doctor_id = ?)");
    $st->execute([$a, $b, $b, $a]);
    return (int)$st->fetchColumn() > 0;
}

function msg_can(array $me, array $other): bool {
    if ((int)$me['id'] === (int)$other['id']) return false;
    if ($me['role'] === 'admin') return $other['role'] !== 'admin';
    if ($other['role'] === 'admin') return true;
    if ($me['role'] === $other['role']) return false;
    return msg_have_appointment((int)$me['id'], (int)$other['id']);
}

function msg_in(array $ids): string { return implode(',', array_map('intval', $ids ?: [0])); }

function msg_notif_link(int $key): string { return '/messages/' . $key; }

function msg_unread_total(array $me): int {
    $st = pdo()->query("SELECT COUNT(*) FROM messages WHERE is_read = 0 AND recipient_id IN (" . msg_in(msg_party($me)) . ")");
    return (int)$st->fetchColumn();
}

function msg_mark_read(array $me, array $other): void {
    pdo()->exec("UPDATE messages SET is_read = 1 WHERE is_read = 0 AND recipient_id IN (" . msg_in(msg_party($me)) . ") AND sender_id IN (" . msg_in(msg_party($other)) . ")");
    $st = pdo()->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0 AND link = ?");
    $st->execute([$me['id'], msg_notif_link(msg_key($other))]);
}

function msg_thread(array $me, array $other, int $after = 0): array {
    $A = msg_in(msg_party($me)); $B = msg_in(msg_party($other));
    $st = pdo()->prepare("SELECT id, sender_id, body, created_at FROM messages
        WHERE id > ? AND ((sender_id IN ($A) AND recipient_id IN ($B)) OR (sender_id IN ($B) AND recipient_id IN ($A)))
        ORDER BY id ASC LIMIT 300");
    $st->execute([$after]);
    $mine = msg_party($me);
    $out = [];
    foreach ($st->fetchAll() as $m) {
        $out[] = ['id' => (int)$m['id'], 'mine' => in_array((int)$m['sender_id'], $mine, true), 'body' => $m['body'], 'at' => str_replace(' ', 'T', $m['created_at'])];
    }
    return $out;
}

function msg_deliver(array $me, array $other, string $body): ?array {
    $body = trim(str_replace("\r\n", "\n", $body));
    if ($body === '' || mb_strlen($body) > 2000) return null;
    $recipient = $other['role'] === 'admin' ? msg_key($other) : (int)$other['id'];
    $now = now_str();
    pdo()->prepare("INSERT INTO messages (sender_id, recipient_id, body, is_read, created_at) VALUES (?,?,?,0,?)")
        ->execute([$me['id'], $recipient, $body, $now]);
    $id = (int)pdo()->lastInsertId();
    // One unread notification per conversation, so the badge does not pile up.
    $notify = function (int $uid, int $key, string $name): void {
        $link = msg_notif_link($key);
        $st = pdo()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND link = ? AND is_read = 0");
        $st->execute([$uid, $link]);
        if ((int)$st->fetchColumn() === 0) notify($uid, 'New message from ' . $name, $link);
    };
    if ($other['role'] === 'admin') {
        foreach (msg_admin_ids() as $aid) $notify($aid, (int)$me['id'], msg_name_plain($me));
    } else {
        $notify((int)$other['id'], $me['role'] === 'admin' ? (msg_admin_ids()[0] ?? (int)$me['id']) : (int)$me['id'], msg_name_plain($me));
    }
    return ['id' => $id, 'mine' => true, 'body' => $body, 'at' => str_replace(' ', 'T', $now)];
}

// English display name used inside stored notifications (translated at render time).
function msg_name_plain(array $u): string {
    if ($u['role'] === 'admin') return 'Clinic Admin';
    return ($u['role'] === 'doctor' ? 'Dr. ' : '') . $u['first_name'] . ' ' . $u['last_name'];
}

function msg_contacts(array $me): array {
    $db = pdo(); $rows = [];
    if ($me['role'] === 'admin') {
        $rows = $db->query("SELECT id, role, first_name, last_name FROM users WHERE role <> 'admin' ORDER BY role, first_name")->fetchAll();
    } else {
        $other = $me['role'] === 'doctor' ? 'patient_id' : 'doctor_id';
        $mine = $me['role'] === 'doctor' ? 'doctor_id' : 'patient_id';
        $st = $db->prepare("SELECT DISTINCT u.id, u.role, u.first_name, u.last_name FROM appointments a JOIN users u ON u.id = a.$other WHERE a.$mine = ? ORDER BY u.first_name");
        $st->execute([$me['id']]);
        $rows = $st->fetchAll();
        if ($aid = (msg_admin_ids()[0] ?? 0)) array_unshift($rows, ['id' => $aid, 'role' => 'admin', 'first_name' => 'Clinic', 'last_name' => 'Administrator']);
    }
    return array_map(fn($r) => ['id' => (int)$r['id'], 'name' => msg_name($r), 'role' => msg_role_label($r['role'])], $rows);
}

function msg_conversations(array $me): array {
    $mine = msg_party($me); $in = msg_in($mine);
    $rows = pdo()->query("SELECT m.id, m.sender_id, m.recipient_id, m.body, m.is_read, m.created_at FROM messages m
        WHERE m.sender_id IN ($in) OR m.recipient_id IN ($in) ORDER BY m.id DESC LIMIT 600")->fetchAll();
    $convos = [];
    foreach ($rows as $m) {
        $incoming = in_array((int)$m['recipient_id'], $mine, true);
        $pid = $incoming ? (int)$m['sender_id'] : (int)$m['recipient_id'];
        $p = msg_load_user($pid);
        if (!$p) continue;
        $key = msg_key($p);
        if (!isset($convos[$key])) $convos[$key] = ['id' => $key, 'name' => msg_name($p), 'role' => msg_role_label($p['role']), 'last' => $m['body'], 'at' => str_replace(' ', 'T', $m['created_at']), 'mine' => !$incoming, 'unread' => 0];
        if ($incoming && !(int)$m['is_read']) $convos[$key]['unread']++;
    }
    return array_values($convos);
}

function messages_page(): void {
    $me = require_login();
    render(cb_t('Messages', 'الرسائل'), ocm_view('messages/inbox', [
        'me' => $me, 'convos' => msg_conversations($me), 'contacts' => msg_contacts($me),
    ]));
}

function messages_thread_page(int $id): void {
    $me = require_login();
    $other = msg_load_user($id);
    if (!$other || !msg_can($me, $other)) { not_found('This conversation is not available.'); return; }
    msg_mark_read($me, $other);
    $msgs = msg_thread($me, $other);
    render(cb_t('Messages', 'الرسائل'), ocm_view('messages/thread', [
        'me' => $me, 'other' => $other, 'key' => msg_key($other), 'msgs' => $msgs,
        'otherName' => msg_name($other), 'otherRole' => msg_role_label($other['role']),
    ]));
}

function messages_send_form(int $id): void {
    $me = require_login();
    verify_csrf();
    $other = msg_load_user($id);
    if (!$other || !msg_can($me, $other)) { not_found('This conversation is not available.'); return; }
    if (msg_deliver($me, $other, post_in('body')) === null) bad('Please write a message (up to 2000 characters).');
    ocm_redirect('/messages/' . msg_key($other));
}

function api_messages_poll(int $id): void {
    $me = current_user();
    if (!$me) json_out(['error' => 'auth'], 401);
    $other = msg_load_user($id);
    if (!$other || !msg_can($me, $other)) json_out(['error' => 'nope'], 404);
    msg_mark_read($me, $other);
    json_out(['messages' => msg_thread($me, $other, (int)get_in('after', '0'))]);
}

function api_messages_send(int $id): void {
    $me = current_user();
    if (!$me) json_out(['error' => 'auth'], 401);
    if (!hash_equals((string)session()->token(), (string)($_POST['_token'] ?? $_POST['csrf'] ?? ''))) json_out(['error' => 'csrf'], 419);
    $other = msg_load_user($id);
    if (!$other || !msg_can($me, $other)) json_out(['error' => 'nope'], 404);
    $m = msg_deliver($me, $other, post_in('body'));
    if ($m === null) json_out(['error' => 'empty'], 422);
    json_out(['message' => $m]);
}

function api_unread(): void {
    $me = current_user();
    if (!$me) json_out(['notifications' => 0, 'messages' => 0]);
    json_out(['notifications' => unread_count((int)$me['id']), 'messages' => msg_unread_total($me)]);
}

function api_inbox(): void {
    $me = current_user();
    if (!$me) json_out(['error' => 'auth'], 401);
    json_out(['convos' => msg_conversations($me)]);
}
