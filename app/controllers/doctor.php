<?php
// Doctor area: dashboard, availability management.

function doctor_dashboard(): void {
    $u = require_role('doctor');
    $db = pdo();
    $today = $db->prepare("SELECT a.*, pu.first_name AS pfirst, pu.last_name AS plast, pu.phone AS pphone, pu.email AS pemail
        FROM appointments a JOIN users pu ON pu.id = a.patient_id
        WHERE a.doctor_id = ? AND a.status = 'booked' AND a.date = ? ORDER BY a.start_time");
    $today->execute([$u['id'], date('Y-m-d')]);
    $up = $db->prepare("SELECT a.*, pu.first_name AS pfirst, pu.last_name AS plast, pu.phone AS pphone, pu.email AS pemail
        FROM appointments a JOIN users pu ON pu.id = a.patient_id
        WHERE a.doctor_id = ? AND a.status = 'booked' AND a.date > ? ORDER BY a.date, a.start_time");
    $up->execute([$u['id'], date('Y-m-d')]);
    $counts = [
        'today' => (int)$db->query("SELECT COUNT(*) FROM appointments WHERE doctor_id = " . (int)$u['id'] . " AND status='booked' AND date = " . $db->quote(date('Y-m-d')))->fetchColumn(),
        'upcoming' => (int)$db->query("SELECT COUNT(*) FROM appointments WHERE doctor_id = " . (int)$u['id'] . " AND status='booked' AND date > " . $db->quote(date('Y-m-d')))->fetchColumn(),
        'slots' => (int)$db->query("SELECT COUNT(*) FROM availabilities WHERE doctor_id = " . (int)$u['id'] . " AND date >= " . $db->quote(date('Y-m-d')))->fetchColumn(),
    ];
    render('Doctor Dashboard', view('doctor/dashboard', ['u' => $u, 'prof' => doctor_profile((int)$u['id']), 'today' => $today->fetchAll(), 'up' => $up->fetchAll(), 'counts' => $counts]));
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
    if ($ap) notify((int)$ap['patient_id'], 'Your visit with Dr. ' . $ap['dlast'] . ' is completed. You can rate it in My Medical File.', '/records');
    ok('Appointment marked as completed.');
    redirect($u['role'] === 'doctor' ? '/doctor/visit/' . $id : home_for($u));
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
        redirect('/doctor/availability');
    }
    $rows = $db->prepare("SELECT a.*, (SELECT COUNT(*) FROM appointments ap WHERE ap.availability_id = a.id) AS booked
        FROM availabilities a WHERE a.doctor_id = ? AND a.date >= ? ORDER BY a.date, a.start_time");
    $rows->execute([$u['id'], date('Y-m-d')]);
    $slots = $rows->fetchAll();
    $byDate = [];
    foreach ($slots as $s) $byDate[$s['date']][] = $s;
    render('My Availability', view('doctor/availability', ['byDate' => $byDate]));
}
