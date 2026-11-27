<?php
// Helpers for v2 features: notifications, ratings, next available slot, stars.

function notify(int $userId, string $message, ?string $link = null, ?string $ukey = null): void {
    try {
        pdo()->prepare("INSERT INTO notifications (user_id, message, link, is_read, ukey, created_at) VALUES (?,?,?,0,?,?)")
            ->execute([$userId, mb_substr($message, 0, 390), $link, $ukey, now_str()]);
    } catch (PDOException $e) { /* duplicate ukey: already notified */ }
}

function notify_admins(string $message, ?string $link = null): void {
    foreach (pdo()->query("SELECT id FROM users WHERE role='admin'")->fetchAll(PDO::FETCH_COLUMN) as $id) notify((int)$id, $message, $link);
}

function unread_count(int $userId): int {
    $st = pdo()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $st->execute([$userId]);
    return (int)$st->fetchColumn();
}

// Reminders for booked visits in the next 24 hours (created lazily, once per appointment).
function ensure_reminders(array $u): void {
    if ($u['role'] === 'admin') return;
    $col = $u['role'] === 'doctor' ? 'doctor_id' : 'patient_id';
    $today = date('Y-m-d'); $tomorrow = date('Y-m-d', strtotime('+1 day'));
    $st = pdo()->prepare("SELECT a.id, a.ref, a.date, a.start_time, pu.first_name AS pf, pu.last_name AS pl, du.first_name AS df, du.last_name AS dl
        FROM appointments a JOIN users pu ON pu.id = a.patient_id JOIN users du ON du.id = a.doctor_id
        WHERE a.$col = ? AND a.status = 'booked' AND a.date >= ? AND a.date <= ?");
    $st->execute([$u['id'], $today, $tomorrow]);
    $nowTs = time();
    foreach ($st->fetchAll() as $a) {
        $ts = strtotime($a['date'] . ' ' . $a['start_time']);
        if ($ts < $nowTs || $ts - $nowTs > 86400) continue;
        $who = $u['role'] === 'doctor' ? $a['pf'] . ' ' . $a['pl'] : 'Dr. ' . $a['df'] . ' ' . $a['dl'];
        notify((int)$u['id'], 'Reminder: visit with ' . $who . ' on ' . fmt_date($a['date']) . ' at ' . $a['start_time'] . '.',
            $u['role'] === 'doctor' ? '/doctor' : '/appointments', 'remind-' . $a['id']);
    }
}

function stars_html(float $avg, int $count = -1): string {
    $p = max(0, min(100, round($avg / 5 * 100)));
    $label = $count === 0 ? 'No reviews yet' : number_format($avg, 1) . ($count > 0 ? " ($count)" : '');
    return '<span class="rating" title="' . h($label) . '"><span class="stars" style="--p:' . $p . '%" aria-hidden="true"></span> <span class="rating-num">' . h($label) . '</span></span>';
}

function rating_map(): array {
    $map = [];
    foreach (pdo()->query("SELECT doctor_id, AVG(rating) AS avg_r, COUNT(*) AS c FROM reviews GROUP BY doctor_id")->fetchAll() as $r)
        $map[(int)$r['doctor_id']] = ['avg' => (float)$r['avg_r'], 'count' => (int)$r['c']];
    return $map;
}

// First free slot in the future for a doctor: ['date'=>, 'start_time'=>] or null.
function next_slot(int $doctorId): ?array {
    $st = pdo()->prepare("SELECT a.id, a.date, a.start_time FROM availabilities a
        WHERE a.doctor_id = ? AND a.date >= ?
          AND a.id NOT IN (SELECT availability_id FROM appointments WHERE availability_id IS NOT NULL)
        ORDER BY a.date, a.start_time LIMIT 30");
    $st->execute([$doctorId, date('Y-m-d')]);
    $now = date('H:i'); $today = date('Y-m-d');
    foreach ($st->fetchAll() as $s) {
        if ($s['date'] === $today && $s['start_time'] <= $now) continue;
        return $s;
    }
    return null;
}

function enrich_doctors(array $docs): array {
    $rm = rating_map();
    foreach ($docs as &$d) {
        $id = (int)$d['id'];
        $d['avg_rating'] = $rm[$id]['avg'] ?? 0.0;
        $d['rating_count'] = $rm[$id]['count'] ?? 0;
        $d['next_slot'] = next_slot($id);
    }
    return $docs;
}

function slot_label(?array $s): string {
    if (!$s) return 'No free times';
    $today = date('Y-m-d');
    if ($s['date'] === $today) return 'Today ' . $s['start_time'];
    if ($s['date'] === date('Y-m-d', strtotime('+1 day'))) return 'Tomorrow ' . $s['start_time'];
    return date('D j M', strtotime($s['date'])) . ' ' . $s['start_time'];
}

function lang(): string {
    static $l = null;
    if ($l !== null) return $l;
    $c = $_SESSION['lang'] ?? ($_COOKIE['ocm_lang'] ?? 'en');
    return $l = ($c === 'ar' ? 'ar' : 'en');
}

// ---------- Inline SVG charts (no external libraries) ----------

function chart_hbar(array $rows, string $cls = 'bar', ?float $max = null, string $suffix = ''): string {
    // rows: [label, value]
    $n = count($rows); if (!$n) return '<p class="muted">No data yet.</p>';
    $max = $max ?? max(1, ...array_map(fn($r) => $r[1], $rows));
    $rowH = 30; $w = 480; $labelW = 150; $h = $n * $rowH + 8;
    $o = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" role="img">';
    foreach ($rows as $i => [$label, $v]) {
        $y = 4 + $i * $rowH; $bw = max(2, ($w - $labelW - 50) * ($v / $max));
        $o .= '<text x="' . ($labelW - 8) . '" y="' . ($y + 17) . '" text-anchor="end">' . h(mb_strimwidth($label, 0, 22, '…')) . '</text>';
        $o .= '<rect class="' . $cls . '" x="' . $labelW . '" y="' . ($y + 3) . '" width="' . round($bw, 1) . '" height="18" rx="4"/>';
        $o .= '<text class="val" x="' . round($labelW + $bw + 6, 1) . '" y="' . ($y + 17) . '">' . h(rtrim(rtrim(number_format($v, 1), '0'), '.') . $suffix) . '</text>';
    }
    return $o . '</svg>';
}

function chart_stacked(array $labels, array $series, array $colors): string {
    // series: name => [values per label]
    $n = count($labels); if (!$n) return '';
    $w = 480; $h = 220; $padL = 28; $padB = 34; $padT = 10; $plotH = $h - $padB - $padT; $plotW = $w - $padL - 6;
    $totals = [];
    foreach ($labels as $i => $_) { $t = 0; foreach ($series as $vals) $t += $vals[$i]; $totals[] = $t; }
    $max = max(1, ...$totals); $step = $max <= 5 ? 1 : (int)ceil($max / 5);
    $top = $step * (int)ceil($max / $step);
    $o = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" role="img">';
    for ($g = 0; $g <= $top; $g += $step) {
        $y = $padT + $plotH - $plotH * ($g / $top);
        $o .= '<line class="grid-line" x1="' . $padL . '" x2="' . $w . '" y1="' . round($y, 1) . '" y2="' . round($y, 1) . '"/><text x="' . ($padL - 5) . '" y="' . round($y + 4, 1) . '" text-anchor="end">' . $g . '</text>';
    }
    $bw = $plotW / $n;
    foreach ($labels as $i => $lab) {
        $x = $padL + $i * $bw + $bw * 0.15; $cw = $bw * 0.7; $yb = $padT + $plotH;
        foreach ($series as $name => $vals) {
            $hh = $plotH * ($vals[$i] / $top);
            if ($hh <= 0) continue;
            $yb -= $hh;
            $o .= '<rect x="' . round($x, 1) . '" y="' . round($yb, 1) . '" width="' . round($cw, 1) . '" height="' . round($hh, 1) . '" fill="' . $colors[$name] . '" rx="2"><title>' . h($lab . ': ' . $name . ' ' . $vals[$i]) . '</title></rect>';
        }
        if ($n <= 14 || $i % 2 === 0) $o .= '<text x="' . round($x + $cw / 2, 1) . '" y="' . ($h - 16) . '" text-anchor="middle">' . h(date('j', strtotime($lab))) . '</text>';
    }
    $o .= '<text x="' . ($padL) . '" y="' . ($h - 3) . '">' . h(date('M', strtotime($labels[0]))) . ' ' . h(date('j', strtotime($labels[0]))) . ' to ' . h(date('M j', strtotime($labels[$n - 1]))) . '</text>';
    return $o . '</svg>';
}

function chart_donut(array $parts, array $colors): string {
    $total = array_sum($parts); if ($total <= 0) return '<p class="muted">No data yet.</p>';
    $cx = 90; $cy = 90; $r = 62; $sw = 28; $C = 2 * M_PI * $r; $off = 0;
    $o = '<svg viewBox="0 0 180 180" role="img" style="max-width:220px;margin:auto">';
    foreach ($parts as $name => $v) {
        if ($v <= 0) continue;
        $len = $C * $v / $total;
        $o .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . $r . '" fill="none" stroke="' . $colors[$name] . '" stroke-width="' . $sw . '" stroke-dasharray="' . round($len, 2) . ' ' . round($C - $len, 2) . '" stroke-dashoffset="' . round(-$off, 2) . '" transform="rotate(-90 ' . $cx . ' ' . $cy . ')"><title>' . h(ucfirst($name) . ': ' . $v) . '</title></circle>';
        $off += $len;
    }
    $o .= '<text class="val" x="90" y="88" text-anchor="middle" style="font-size:26px">' . $total . '</text><text x="90" y="106" text-anchor="middle">appointments</text></svg>';
    return $o;
}
