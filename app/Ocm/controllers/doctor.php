<?php
// Doctor area: dashboard, availability management.

function doctor_dashboard(): void {
    $u = require_role('doctor');
    $db = pdo();
    $today = $db->prepare("SELECT a.*, pu.first_name AS pfirst, pu.last_name AS plast, pu.phone AS pphone, pu.email AS pemail
        FROM appointments a JOIN users pu ON pu.id = a.patient_id
        WHERE a.doctor_id = ? AND a.status = 'booked' AND a.date <= ? ORDER BY a.date, a.start_time");
    $today->execute([$u['id'], date('Y-m-d')]);
    $up = $db->prepare("SELECT a.*, pu.first_name AS pfirst, pu.last_name AS plast, pu.phone AS pphone, pu.email AS pemail
        FROM appointments a JOIN users pu ON pu.id = a.patient_id
        WHERE a.doctor_id = ? AND a.status = 'booked' AND a.date > ? ORDER BY a.date, a.start_time");
    $up->execute([$u['id'], date('Y-m-d')]);
    $counts = [
        'today' => (int)$db->query("SELECT COUNT(*) FROM appointments WHERE doctor_id = " . (int)$u['id'] . " AND status='booked' AND date <= " . $db->quote(date('Y-m-d')))->fetchColumn(),
        'upcoming' => (int)$db->query("SELECT COUNT(*) FROM appointments WHERE doctor_id = " . (int)$u['id'] . " AND status='booked' AND date > " . $db->quote(date('Y-m-d')))->fetchColumn(),
        'slots' => (int)$db->query("SELECT COUNT(*) FROM availabilities WHERE doctor_id = " . (int)$u['id'] . " AND date >= " . $db->quote(date('Y-m-d')))->fetchColumn(),
    ];
    $done = $db->prepare("SELECT a.*, pu.first_name AS pfirst, pu.last_name AS plast, r.rating, r.comment AS review_comment,
            (SELECT COUNT(*) FROM visits v WHERE v.appointment_id = a.id) AS has_visit
        FROM appointments a JOIN users pu ON pu.id = a.patient_id LEFT JOIN reviews r ON r.appointment_id = a.id
        WHERE a.doctor_id = ? AND a.status = 'completed' ORDER BY a.date DESC, a.start_time DESC LIMIT 15");
    $done->execute([$u['id']]);
    $todayRows = $today->fetchAll(); $upRows = $up->fetchAll();
    $nowT = date('H:i'); $next = null;
    foreach (array_merge($todayRows, $upRows) as $a) {
        if ($a['date'] > date('Y-m-d') || ($a['date'] === date('Y-m-d') && $a['start_time'] >= $nowT)) { $next = $a; break; }
    }
    $rt = $db->prepare("SELECT AVG(rating) AS a, COUNT(*) AS c FROM reviews WHERE doctor_id = ?");
    $rt->execute([$u['id']]);
    $rr = $rt->fetch();
    $pc = $db->prepare("SELECT COUNT(DISTINCT patient_id) FROM appointments WHERE doctor_id = ? AND status IN ('booked','completed')");
    $pc->execute([$u['id']]);
    $counts['rating'] = (float)($rr['a'] ?? 0); $counts['reviews'] = (int)($rr['c'] ?? 0); $counts['patients'] = (int)$pc->fetchColumn();
    $rv = $db->prepare("SELECT r.rating, r.comment, r.created_at, pu.first_name, pu.last_name FROM reviews r JOIN users pu ON pu.id = r.patient_id WHERE r.doctor_id = ? ORDER BY r.id DESC LIMIT 3");
    $rv->execute([$u['id']]);
    render('Doctor Dashboard', ocm_view('doctor/dashboard', ['u' => $u, 'prof' => doctor_profile((int)$u['id']), 'today' => $todayRows, 'up' => $upRows, 'counts' => $counts, 'done' => $done->fetchAll(), 'next' => $next, 'reviews' => $rv->fetchAll()]));
}

function doctor_patients(): void {
    $u = require_role('doctor');
    $db = pdo();
    $q = get_in('q');
    $sql = "SELECT pu.id, pu.first_name, pu.last_name, pu.phone, pu.email, COUNT(*) AS visits,
            SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) AS done,
            MAX(a.date) AS last_date,
            MIN(CASE WHEN a.status = 'booked' AND a.date >= ? THEN a.date END) AS next_date
        FROM appointments a JOIN users pu ON pu.id = a.patient_id
        WHERE a.doctor_id = ? AND a.status IN ('booked','completed')";
    $args = [date('Y-m-d'), $u['id']];
    if ($q !== '') { $sql .= " AND (pu.first_name LIKE ? OR pu.last_name LIKE ? OR pu.email LIKE ?)"; $like = '%' . $q . '%'; array_push($args, $like, $like, $like); }
    $sql .= " GROUP BY pu.id, pu.first_name, pu.last_name, pu.phone, pu.email ORDER BY MAX(a.date) DESC";
    $st = $db->prepare($sql);
    $st->execute($args);
    render('Patients', ocm_view('doctor/patients', ['rows' => $st->fetchAll(), 'q' => $q]));
}

function complete_appointment(int $id): void {
    $u = require_role('doctor', 'admin');
    verify_csrf();
    $db = pdo();
    if ($u['role'] === 'doctor') {
        $st = $db->prepare("UPDATE appointments SET status='completed', availability_id=NULL WHERE id=? AND doctor_id=? AND status='booked'");
        $st->execute([$id, $u['id']]);
    } else {
        $st = $db->prepare("UPDATE appointments SET status='completed', availability_id=NULL WHERE id=? AND status='booked'");
        $st->execute([$id]);
    }
    $ap = appt_full($id);
    if ($ap) notify((int)$ap['patient_id'], 'Your visit with Dr. ' . $ap['dlast'] . ' is completed. You can rate it in My Medical File.', '/appointments/' . $id . '/review');
    ok('Appointment marked as completed.');
    ocm_redirect($u['role'] === 'doctor' ? '/doctor/visit/' . $id : home_for($u));
}

function availability_page(): void {
    $u = require_role('doctor');
    $db = pdo();
    if (is_post()) {
        verify_csrf();
        $action = post_in('action');
        if ($action === 'add') {
            $date = post_in('date'); $from = post_in('from'); $to = post_in('to'); $len = (int)post_in('length', '30');
            if (!valid_date($date)) bad('Please choose a valid date.');
            elseif ($date < date('Y-m-d')) bad('You cannot add availability in the past.');
            elseif (!valid_time($from) || !valid_time($to) || strtotime("$date $to") <= strtotime("$date $from")) bad('End time must be after start time.');
            elseif (!in_array($len, [15, 20, 30, 45, 60], true)) bad('Invalid slot length.');
            else {
                $n = make_slots($db, (int)$u['id'], $date, $from, $to, $len);
                if ($n > 0) ok("Added $n new time slots on " . fmt_date($date) . '.');
                else bad('No new slots were added (duplicates are skipped).');
            }
        } elseif ($action === 'delete') {
            $slotId = (int)post_in('slot_id', '0');
            $st = $db->prepare("SELECT COUNT(*) FROM appointments WHERE availability_id = ?");
            $st->execute([$slotId]);
            if ((int)$st->fetchColumn() > 0) bad('This slot is booked by a patient and cannot be removed.');
            else {
                $st = $db->prepare("DELETE FROM availabilities WHERE id = ? AND doctor_id = ?");
                $st->execute([$slotId, $u['id']]);
                ok('Time slot removed.');
            }
        }
        ocm_redirect('/doctor/availability');
    }
    $rows = $db->prepare("SELECT a.*, (SELECT COUNT(*) FROM appointments ap WHERE ap.availability_id = a.id) AS booked
        FROM availabilities a WHERE a.doctor_id = ? AND a.date >= ? ORDER BY a.date, a.start_time");
    $rows->execute([$u['id'], date('Y-m-d')]);
    $slots = $rows->fetchAll();
    $byDate = [];
    foreach ($slots as $s) $byDate[$s['date']][] = $s;
    render('My Availability', ocm_view('doctor/availability', ['byDate' => $byDate]));
}

// ---------- General patient record (reports added by doctors) ----------

function doctor_patient_record(int $pid): void {
    $u = require_role('doctor');
    $db = pdo();
    $st = $db->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND patient_id = ? AND status = 'completed'");
    $st->execute([$u['id'], $pid]);
    if ((int)$st->fetchColumn() < 1) { not_found('You can add reports for patients after you complete a visit with them.'); return; }
    $pst = $db->prepare("SELECT * FROM users WHERE id = ? AND role = 'patient'");
    $pst->execute([$pid]);
    $patient = $pst->fetch();
    if (!$patient) { not_found('Patient not found.'); return; }
    $apptId = (int)($_POST['appointment_id'] ?? $_GET['appt'] ?? 0);
    if ($apptId) {
        $q = $db->prepare("SELECT id FROM appointments WHERE id = ? AND doctor_id = ? AND patient_id = ?");
        $q->execute([$apptId, $u['id'], $pid]);
        if (!$q->fetchColumn()) $apptId = 0;
    }
    if (is_post()) {
        verify_csrf();
        $title = mb_substr(post_in('title'), 0, 200);
        $body = post_in('body');
        if ($body === '') bad('Please write the report text.');
        elseif (mb_strlen($body) > 5000) bad('Report is too long (5000 characters max).');
        else {
            $db->prepare("INSERT INTO patient_reports (patient_id, doctor_id, appointment_id, title, body, created_at) VALUES (?,?,?,?,?,?)")
                ->execute([$pid, $u['id'], $apptId ?: null, $title !== '' ? $title : null, $body, now_str()]);
            notify($pid, 'Dr. ' . $u['last_name'] . ' added a report to your medical file.', '/records');
            ok('Report added to the patient record.');
            ocm_redirect('/doctor/patients/' . $pid . '/record');
        }
    }
    $rp = $db->prepare("SELECT r.*, du.first_name AS dfirst, du.last_name AS dlast FROM patient_reports r JOIN users du ON du.id = r.doctor_id WHERE r.patient_id = ? ORDER BY r.id DESC");
    $rp->execute([$pid]);
    render('Patient record', ocm_view('doctor/patient_record', ['patient' => $patient, 'reports' => $rp->fetchAll(), 'apptId' => $apptId, 'me' => (int)$u['id']]));
}

// ---------- Patient profile (read-only view for doctors who have an appointment with the patient) ----------

function doctor_patient_profile(int $pid): void {
    $u = require_role('doctor');
    $db = pdo();
    $st = $db->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND patient_id = ? AND status IN ('booked','completed')");
    $st->execute([$u['id'], $pid]);
    if ((int)$st->fetchColumn() < 1) { not_found('You can view the profile of patients who have an appointment with you.'); return; }
    $pst = $db->prepare("SELECT * FROM users WHERE id = ? AND role = 'patient'");
    $pst->execute([$pid]);
    $patient = $pst->fetch();
    if (!$patient) { not_found('Patient not found.'); return; }
    $ap = $db->prepare("SELECT * FROM appointments WHERE doctor_id = ? AND patient_id = ? AND status IN ('booked','completed') ORDER BY date DESC, start_time DESC");
    $ap->execute([$u['id'], $pid]);
    $appts = $ap->fetchAll();
    $rp = $db->prepare("SELECT r.*, du.first_name AS dfirst, du.last_name AS dlast FROM patient_reports r JOIN users du ON du.id = r.doctor_id WHERE r.patient_id = ? ORDER BY r.id DESC");
    $rp->execute([$pid]);
    $hasDone = false;
    foreach ($appts as $a) if ($a['status'] === 'completed') { $hasDone = true; break; }
    render('Patient profile', ocm_view('doctor/patient_profile', ['patient' => $patient, 'appts' => $appts, 'reports' => $rp->fetchAll(), 'hasDone' => $hasDone]));
}
