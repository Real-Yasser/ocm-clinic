<?php
// v2 features: reviews, medical records, visit notes, weekly calendar, notifications, charts, PDF/QR, language.

function appt_full(int $id): ?array {
    $st = pdo()->prepare("SELECT a.*, pu.first_name AS pfirst, pu.last_name AS plast, pu.phone AS pphone, pu.email AS pemail, pu.dob AS pdob, pu.gender AS pgender,
        du.first_name AS dfirst, du.last_name AS dlast, d.name AS department
        FROM appointments a JOIN users pu ON pu.id = a.patient_id JOIN users du ON du.id = a.doctor_id
        LEFT JOIN doctor_profiles dp ON dp.user_id = du.id LEFT JOIN departments d ON d.id = dp.department_id WHERE a.id = ?");
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

// ---------- Reviews (patient) ----------

function review_page(int $id): void {
    $u = require_role('patient');
    $db = pdo();
    $a = appt_full($id);
    if (!$a || (int)$a['patient_id'] !== (int)$u['id']) { not_found('Appointment not found.'); return; }
    if ($a['status'] !== 'completed') { bad('You can review a doctor after the visit is completed.'); ocm_redirect('/records'); }
    $st = $db->prepare("SELECT * FROM reviews WHERE appointment_id = ?");
    $st->execute([$id]);
    $rv = $st->fetch() ?: null;
    if (is_post()) {
        verify_csrf();
        $rating = (int)post_in('rating', '0');
        $comment = post_in('comment');
        if ($rating < 1 || $rating > 5) bad('Please choose a rating from 1 to 5 stars.');
        elseif (mb_strlen($comment) > 500) bad('Comment is too long (500 characters max).');
        else {
            if ($rv) $db->prepare("UPDATE reviews SET rating=?, comment=? WHERE id=?")->execute([$rating, $comment !== '' ? $comment : null, $rv['id']]);
            else {
                $db->prepare("INSERT INTO reviews (appointment_id, patient_id, doctor_id, rating, comment, created_at) VALUES (?,?,?,?,?,?)")
                    ->execute([$id, $u['id'], $a['doctor_id'], $rating, $comment !== '' ? $comment : null, now_str()]);
                notify((int)$a['doctor_id'], 'New ' . $rating . '-star review from ' . $u['first_name'] . ' ' . mb_substr($u['last_name'], 0, 1) . '.', '/doctors/' . (int)$a['doctor_id']);
            }
            ok('Thank you! Your review was saved.');
            ocm_redirect('/records');
        }
    }
    render('Review your visit', ocm_view('patient/review', ['a' => $a, 'rv' => $rv]));
}

// ---------- Medical records ----------

function patient_records(): void {
    $u = require_role('patient');
    $db = pdo();
    $st = $db->prepare("SELECT v.*, a.ref, a.date, a.start_time, a.reason, du.first_name AS dfirst, du.last_name AS dlast, d.name AS department,
            a.id AS appt_id, r.rating, r.comment AS review_comment
        FROM visits v JOIN appointments a ON a.id = v.appointment_id JOIN users du ON du.id = v.doctor_id
        LEFT JOIN doctor_profiles dp ON dp.user_id = du.id LEFT JOIN departments d ON d.id = dp.department_id
        LEFT JOIN reviews r ON r.appointment_id = a.id
        WHERE v.patient_id = ? ORDER BY a.date DESC, a.start_time DESC");
    $st->execute([$u['id']]);
    $visits = $st->fetchAll();
    $rx = $db->prepare("SELECT * FROM prescriptions WHERE visit_id = ? ORDER BY id");
    foreach ($visits as &$v) { $rx->execute([$v['id']]); $v['rx'] = $rx->fetchAll(); }
    unset($v);
    // Completed visits without a written record yet
    $st = $db->prepare("SELECT a.*, du.first_name AS dfirst, du.last_name AS dlast, r.rating FROM appointments a JOIN users du ON du.id = a.doctor_id
        LEFT JOIN reviews r ON r.appointment_id = a.id
        WHERE a.patient_id = ? AND a.status='completed' AND a.id NOT IN (SELECT appointment_id FROM visits) ORDER BY a.date DESC");
    $st->execute([$u['id']]);
    $pending = $st->fetchAll();
    $rp = $db->prepare("SELECT r.*, du.first_name AS dfirst, du.last_name AS dlast FROM patient_reports r JOIN users du ON du.id = r.doctor_id WHERE r.patient_id = ? ORDER BY r.id DESC");
    $rp->execute([$u['id']]);
    render('My Medical File', ocm_view('patient/records', ['u' => $u, 'visits' => $visits, 'pending' => $pending, 'reports' => $rp->fetchAll()]));
}

// ---------- Visit notes + prescriptions (doctor) ----------

function doctor_visit(int $id): void {
    $u = require_role('doctor');
    $db = pdo();
    $a = appt_full($id);
    if (!$a || (int)$a['doctor_id'] !== (int)$u['id']) { not_found('Appointment not found.'); return; }
    if ($a['status'] === 'cancelled') { bad('This appointment was cancelled.'); ocm_redirect('/doctor'); }
    if ($a['status'] === 'booked' && $a['date'] > date('Y-m-d')) { bad('You can write visit notes on the day of the visit.'); ocm_redirect('/doctor'); }
    $st = $db->prepare("SELECT * FROM visits WHERE appointment_id = ?");
    $st->execute([$id]);
    $visit = $st->fetch() ?: null;
    $rx = [];
    if ($visit) { $q = $db->prepare("SELECT * FROM prescriptions WHERE visit_id = ? ORDER BY id"); $q->execute([$visit['id']]); $rx = $q->fetchAll(); }
    if (is_post()) {
        verify_csrf();
        $dx = post_in('diagnosis'); $notes = post_in('notes');
        $meds = (array)($_POST['med'] ?? []); $doses = (array)($_POST['dose'] ?? []); $ins = (array)($_POST['instr'] ?? []);
        if ($dx === '' && $notes === '') bad('Please write a diagnosis or notes.');
        elseif (mb_strlen($dx) > 250) bad('Diagnosis is too long.');
        else {
            $db->beginTransaction();
            try {
                if ($visit) {
                    $db->prepare("UPDATE visits SET diagnosis=?, notes=? WHERE id=?")->execute([$dx !== '' ? $dx : null, $notes !== '' ? $notes : null, $visit['id']]);
                    $vid = (int)$visit['id'];
                    $db->prepare("DELETE FROM prescriptions WHERE visit_id = ?")->execute([$vid]);
                } else {
                    $db->prepare("INSERT INTO visits (appointment_id, patient_id, doctor_id, diagnosis, notes, created_at) VALUES (?,?,?,?,?,?)")
                        ->execute([$id, $a['patient_id'], $u['id'], $dx !== '' ? $dx : null, $notes !== '' ? $notes : null, now_str()]);
                    $vid = (int)$db->lastInsertId();
                }
                $pi = $db->prepare("INSERT INTO prescriptions (visit_id, medication, dosage, instructions) VALUES (?,?,?,?)");
                foreach ($meds as $i => $m) {
                    $m = trim((string)$m);
                    if ($m === '') continue;
                    $pi->execute([$vid, mb_substr($m, 0, 150), mb_substr(trim((string)($doses[$i] ?? '')), 0, 150) ?: null, mb_substr(trim((string)($ins[$i] ?? '')), 0, 250) ?: null]);
                }
                $complete = $a['status'] === 'booked' && post_in('complete') === '1';
                if ($complete) $db->prepare("UPDATE appointments SET status='completed', availability_id=NULL WHERE id=? AND status='booked'")->execute([$id]);
                $db->commit();
            } catch (PDOException $e) { $db->rollBack(); bad('Could not save the visit record.'); ocm_redirect('/doctor/visit/' . $id); }
            if ($a['status'] === 'booked' && post_in('complete') === '1') notify((int)$a['patient_id'], 'Your visit with Dr. ' . $u['last_name'] . ' is completed. You can rate it in My Medical File.', '/appointments/' . $id . '/review');
            notify((int)$a['patient_id'], 'Your visit record from Dr. ' . $u['last_name'] . ' is ready in My Medical File.', '/records');
            ok($a['status'] === 'booked' && post_in('complete') === '1' ? 'Visit saved and marked as completed.' : 'Visit record saved.');
            ocm_redirect('/doctor');
        }
    }
    render('Visit notes', ocm_view('doctor/visit', ['a' => $a, 'visit' => $visit, 'rx' => $rx]));
}

// ---------- Weekly calendar (doctor) ----------

function doctor_calendar(): void {
    $u = require_role('doctor');
    $db = pdo();
    $d = get_in('week', date('Y-m-d'));
    if (!valid_date($d)) $d = date('Y-m-d');
    // Week runs Saturday to Friday (clinic week)
    $dow = (int)date('w', strtotime($d));            // 0 Sun .. 6 Sat
    $back = ($dow + 1) % 7;                           // days since Saturday
    $start = date('Y-m-d', strtotime("$d -$back day"));
    $days = [];
    for ($i = 0; $i < 7; $i++) $days[] = date('Y-m-d', strtotime("$start +$i day"));
    $end = $days[6];
    $grid = []; $times = [];
    $st = $db->prepare("SELECT a.date, a.start_time, a.end_time, (SELECT COUNT(*) FROM appointments ap WHERE ap.availability_id = a.id) AS taken
        FROM availabilities a WHERE a.doctor_id = ? AND a.date BETWEEN ? AND ?");
    $st->execute([$u['id'], $start, $end]);
    foreach ($st->fetchAll() as $s) {
        $times[$s['start_time']] = 1;
        if (!(int)$s['taken']) $grid[$s['date']][$s['start_time']] = ['type' => 'free', 'end' => $s['end_time']];
    }
    $st = $db->prepare("SELECT a.id, a.date, a.start_time, a.end_time, a.status, a.reason, pu.first_name, pu.last_name FROM appointments a
        JOIN users pu ON pu.id = a.patient_id WHERE a.doctor_id = ? AND a.status IN ('booked','completed') AND a.date BETWEEN ? AND ?");
    $st->execute([$u['id'], $start, $end]);
    foreach ($st->fetchAll() as $a) {
        $times[$a['start_time']] = 1;
        $grid[$a['date']][$a['start_time']] = ['type' => $a['status'], 'id' => $a['id'], 'name' => $a['first_name'] . ' ' . $a['last_name'], 'reason' => $a['reason'], 'end' => $a['end_time']];
    }
    ksort($times);
    $stats = ['booked' => 0, 'free' => 0, 'completed' => 0];
    foreach ($grid as $row) foreach ($row as $c) $stats[$c['type']]++;
    render('Weekly calendar', ocm_view('doctor/calendar', [
        'days' => $days, 'times' => array_keys($times), 'grid' => $grid, 'stats' => $stats,
        'prev' => date('Y-m-d', strtotime("$start -7 day")), 'next' => date('Y-m-d', strtotime("$start +7 day")),
    ]));
}

// ---------- Notifications ----------

function notifications_page(): void {
    $u = require_login();
    ensure_reminders($u);
    $st = pdo()->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 60");
    $st->execute([$u['id']]);
    render('Notifications', ocm_view('notifications', ['rows' => $st->fetchAll()]));
}

function notification_go(int $id): void {
    $u = require_login();
    $st = pdo()->prepare("SELECT * FROM notifications WHERE id = ? AND user_id = ?");
    $st->execute([$id, $u['id']]);
    $n = $st->fetch();
    if (!$n) ocm_redirect('/notifications');
    pdo()->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?")->execute([$id]);
    $link = (string)($n['link'] ?? '');
    ocm_redirect(($link !== '' && $link[0] === '/') ? $link : '/notifications');
}

function notifications_read_all(): void {
    $u = require_login();
    verify_csrf();
    pdo()->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$u['id']]);
    ok('All notifications marked as read.');
    ocm_redirect('/notifications');
}

function notifications_clear(): void {
    $u = require_login();
    verify_csrf();
    pdo()->prepare("DELETE FROM notifications WHERE user_id = ? AND is_read = 1")->execute([$u['id']]);
    ok('Read notifications cleared.');
    ocm_redirect('/notifications');
}

// ---------- Language ----------

function set_language(string $lang): void {
    $lang = $lang === 'ar' ? 'ar' : 'en';
    session(['ocm_lang' => $lang]);
    $cookie = cookie('ocm_lang', $lang, 60 * 24 * 365, '/', null, null, false);
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $p = parse_url($ref);
    if ($ref !== '' && ($p['host'] ?? '') === preg_replace('/:\d+$/', '', $host)) {
        $path = ($p['path'] ?? '/') . (isset($p['query']) ? '?' . $p['query'] : '');
        throw new \Illuminate\Http\Exceptions\HttpResponseException(response()->redirectTo($path)->withCookie($cookie));
    }
    throw new \Illuminate\Http\Exceptions\HttpResponseException(response()->redirectTo(url('/'))->withCookie($cookie));
}

// ---------- Booking PDF + QR verification ----------

function confirmation_pdf(string $ref): void {
    $u = require_role('patient', 'admin');
    $st = pdo()->prepare("SELECT id, patient_id FROM appointments WHERE ref = ?");
    $st->execute([$ref]);
    $r = $st->fetch();
    if (!$r || ($u['role'] === 'patient' && (int)$r['patient_id'] !== (int)$u['id'])) { not_found('Booking not found.'); return; }
    $a = appt_full((int)$r['id']);
    $pdf = booking_pdf($a, verify_url($ref));
    throw new \Illuminate\Http\Exceptions\HttpResponseException(response($pdf, 200, [
        'Content-Type' => 'application/pdf',
        'Content-Disposition' => 'attachment; filename="OCM-booking-' . $ref . '.pdf"',
        'Content-Length' => strlen($pdf),
    ]));
}

function verify_booking(string $ref): void {
    $st = pdo()->prepare("SELECT id FROM appointments WHERE ref = ?");
    $st->execute([$ref]);
    $r = $st->fetch();
    if (!$r) { not_found('No booking was found with this reference.'); return; }
    render('Verify booking', ocm_view('verify', ['a' => appt_full((int)$r['id'])]));
}
