<?php
// Patient area: dashboard, booking, appointments, profile, enquiries.

function patient_dashboard(): void {
    $u = require_role('patient');
    $db = pdo();
    $up = $db->prepare("SELECT a.*, du.first_name AS dfirst, du.last_name AS dlast, d.name AS department
        FROM appointments a JOIN users du ON du.id = a.doctor_id
        LEFT JOIN doctor_profiles dp ON dp.user_id = du.id
        LEFT JOIN departments d ON d.id = dp.department_id
        WHERE a.patient_id = ? AND a.status = 'booked' AND a.date >= ? ORDER BY a.date, a.start_time");
    $up->execute([$u['id'], date('Y-m-d')]);
    $past = $db->prepare("SELECT a.*, du.first_name AS dfirst, du.last_name AS dlast, d.name AS department
        FROM appointments a JOIN users du ON du.id = a.doctor_id
        LEFT JOIN doctor_profiles dp ON dp.user_id = du.id
        LEFT JOIN departments d ON d.id = dp.department_id
        WHERE a.patient_id = ? AND (a.status != 'booked' OR a.date < ?) ORDER BY a.date DESC, a.start_time DESC LIMIT 10");
    $past->execute([$u['id'], date('Y-m-d')]);
    render('My Dashboard', ocm_view('patient/dashboard', ['u' => $u, 'up' => $up->fetchAll(), 'past' => $past->fetchAll()]));
}

function book_page(): void {
    $u = require_role('patient');
    $doctorId = (int)get_in('doctor', '0');
    if (!$doctorId) { ocm_redirect('/doctors'); }
    $db = pdo();
    $st = $db->prepare("SELECT u.*, dp.title, dp.bio, dp.photo, d.name AS department FROM users u
        JOIN doctor_profiles dp ON dp.user_id = u.id
        LEFT JOIN departments d ON d.id = dp.department_id
        WHERE u.id = ? AND u.role='doctor'");
    $st->execute([$doctorId]);
    $doc = $st->fetch();
    if (!$doc) { http_response_code(404); render('Not found', ocm_view('error', ['code' => 404, 'message' => 'This doctor does not exist.'])); return; }

    if (is_post()) {
        verify_csrf();
        $slotId = (int)post_in('slot_id', '0');
        $reason = post_in('reason');
        if (!$slotId) { bad('Please choose an appointment time.'); ocm_redirect('/book?doctor=' . $doctorId); }
        try {
            $ref = book_slot($db, $slotId, (int)$u['id'], $reason);
            send_mail($u['email'], 'Appointment booked — ' . $ref,
                "Dear {$u['first_name']},\n\nYour appointment with Dr. {$doc['first_name']} {$doc['last_name']} is booked.\nBooking reference: $ref\n\nYou can view or cancel it from your dashboard.\n\n" . APP_SHORT);
            notify((int)$u['id'], 'Booking confirmed: Dr. ' . $doc['first_name'] . ' ' . $doc['last_name'] . ', ref ' . $ref . '.', '/confirmation/' . $ref);
            $bk = pdo()->prepare("SELECT date, start_time FROM appointments WHERE ref = ?"); $bk->execute([$ref]); $bk = $bk->fetch();
            notify((int)$doc['id'], 'New booking from ' . $u['first_name'] . ' ' . $u['last_name'] . ' on ' . fmt_date($bk['date']) . ' at ' . $bk['start_time'] . '.', '/doctor');
            ocm_redirect('/confirmation/' . $ref);
        } catch (OcmDomainException $e) {
            bad($e->getMessage());
            ocm_redirect('/book?doctor=' . $doctorId);
        }
    }
    render('Book an appointment', ocm_view('patient/book', ['u' => $u, 'doc' => $doc, 'date' => get_in('date', date('Y-m-d'))]));
}

// Shared booking transaction with slot locking.
function book_slot(PDO $db, int $slotId, int $patientId, string $reason): string {
    $driver = db_driver();
    $db->beginTransaction();
    if ($driver === 'sqlite') { /* PDO sqlite transaction is deferred; rely on UNIQUE */ }
    try {
        if ($driver === 'mysql') {
            $st = $db->prepare("SELECT * FROM availabilities WHERE id = ? FOR UPDATE");
            $st->execute([$slotId]);
            $slot = $st->fetch();
        } else {
            $st = $db->prepare("SELECT * FROM availabilities WHERE id = ?");
            $st->execute([$slotId]);
            $slot = $st->fetch();
        }
        if (!$slot) throw new OcmDomainException('This time slot no longer exists.');
        if ($slot['date'] < date('Y-m-d')) throw new OcmDomainException('This time slot is in the past.');
        $st = $db->prepare("SELECT COUNT(*) FROM appointments WHERE availability_id = ?");
        $st->execute([$slotId]);
        if ((int)$st->fetchColumn() > 0) throw new OcmDomainException('Sorry, this slot was just booked by someone else. Please pick another time.');
        $ref = booking_ref($db);
        $st = $db->prepare("INSERT INTO appointments (ref, patient_id, doctor_id, availability_id, date, start_time, end_time, reason, status, created_at)
            VALUES (?,?,?,?,?,?,?,?,'booked',?)");
        $st->execute([$ref, $patientId, (int)$slot['doctor_id'], $slotId, $slot['date'], $slot['start_time'], $slot['end_time'], $reason !== '' ? $reason : null, now_str()]);
        $db->commit();
        return $ref;
    } catch (OcmDomainException $e) {
        $db->rollBack();
        throw $e;
    } catch (PDOException $e) {
        $db->rollBack();
        throw new OcmDomainException('Sorry, this slot was just booked by someone else. Please pick another time.');
    }
}

function confirmation_page(string $ref): void {
    $u = require_role('patient');
    $st = pdo()->prepare("SELECT a.*, du.first_name AS dfirst, du.last_name AS dlast, d.name AS department
        FROM appointments a JOIN users du ON du.id = a.doctor_id
        LEFT JOIN doctor_profiles dp ON dp.user_id = du.id
        LEFT JOIN departments d ON d.id = dp.department_id
        WHERE a.ref = ? AND a.patient_id = ?");
    $st->execute([$ref, $u['id']]);
    $a = $st->fetch();
    if (!$a) { http_response_code(404); render('Not found', ocm_view('error', ['code' => 404, 'message' => 'Booking not found.'])); return; }
    render('Appointment booked', ocm_view('patient/confirmation', ['a' => $a]));
}

function patient_appointments(): void {
    $u = require_role('patient');
    $st = pdo()->prepare("SELECT a.*, du.first_name AS dfirst, du.last_name AS dlast, d.name AS department, r.rating
        FROM appointments a JOIN users du ON du.id = a.doctor_id
        LEFT JOIN doctor_profiles dp ON dp.user_id = du.id
        LEFT JOIN departments d ON d.id = dp.department_id
        LEFT JOIN reviews r ON r.appointment_id = a.id
        WHERE a.patient_id = ? ORDER BY a.date DESC, a.start_time DESC");
    $st->execute([$u['id']]);
    render('My Appointments', ocm_view('patient/appointments', ['rows' => $st->fetchAll()]));
}

function cancel_appointment(int $id): void {
    $u = require_role('patient', 'doctor', 'admin');
    verify_csrf();
    $db = pdo();
    $st = $db->prepare("SELECT * FROM appointments WHERE id = ?");
    $st->execute([$id]);
    $a = $st->fetch();
    if (!$a) { bad('Appointment not found.'); ocm_redirect(home_for($u)); }
    $owns = ($u['role'] === 'patient' && (int)$a['patient_id'] === (int)$u['id'])
        || ($u['role'] === 'doctor' && (int)$a['doctor_id'] === (int)$u['id'])
        || $u['role'] === 'admin';
    if (!$owns) { bad('You cannot cancel this appointment.'); ocm_redirect(home_for($u)); }
    if ($a['status'] !== 'booked') { bad('Only booked appointments can be cancelled.'); ocm_redirect(home_for($u)); }
    $st = $db->prepare("UPDATE appointments SET status='cancelled', availability_id=NULL WHERE id = ?");
    $st->execute([$id]);
    $who = $u['first_name'] . ' ' . $u['last_name'];
    $desc = 'on ' . fmt_date($a['date']) . ' at ' . $a['start_time'] . ' (ref ' . $a['ref'] . ')';
    if ($u['role'] !== 'patient') notify((int)$a['patient_id'], 'Your appointment ' . $desc . ' was cancelled by the clinic.', '/appointments');
    if ($u['role'] !== 'doctor') notify((int)$a['doctor_id'], ($u['role'] === 'patient' ? $who : 'The clinic') . ' cancelled the appointment ' . $desc . '.', '/doctor');
    ok('Appointment cancelled. The slot is free again.');
    ocm_redirect(home_for($u));
}

function modify_page(int $id): void {
    $u = require_role('patient');
    $db = pdo();
    $st = $db->prepare("SELECT a.*, du.first_name AS dfirst, du.last_name AS dlast, d.name AS department
        FROM appointments a JOIN users du ON du.id = a.doctor_id
        LEFT JOIN doctor_profiles dp ON dp.user_id = du.id
        LEFT JOIN departments d ON d.id = dp.department_id
        WHERE a.id = ? AND a.patient_id = ?");
    $st->execute([$id, $u['id']]);
    $a = $st->fetch();
    if (!$a || $a['status'] !== 'booked') { bad('This appointment cannot be modified.'); ocm_redirect('/appointments'); }

    if (is_post()) {
        verify_csrf();
        $slotId = (int)post_in('slot_id', '0');
        try {
            $db->beginTransaction();
            $st = $db->prepare("SELECT * FROM availabilities WHERE id = ?" . (db_driver() === 'mysql' ? ' FOR UPDATE' : ''));
            $st->execute([$slotId]);
            $slot = $st->fetch();
            if (!$slot || (int)$slot['doctor_id'] !== (int)$a['doctor_id']) throw new OcmDomainException('Please choose a valid slot with the same doctor.');
            if ($slot['date'] < date('Y-m-d')) throw new OcmDomainException('This time slot is in the past.');
            $st = $db->prepare("SELECT COUNT(*) FROM appointments WHERE availability_id = ?");
            $st->execute([$slotId]);
            if ((int)$st->fetchColumn() > 0) throw new OcmDomainException('Sorry, this slot was just booked by someone else. Please pick another time.');
            $st = $db->prepare("UPDATE appointments SET availability_id=?, date=?, start_time=?, end_time=? WHERE id=?");
            $st->execute([$slotId, $slot['date'], $slot['start_time'], $slot['end_time'], $id]);
            $db->commit();
            notify((int)$a['doctor_id'], $u['first_name'] . ' ' . $u['last_name'] . ' moved an appointment to ' . fmt_date($slot['date']) . ' at ' . $slot['start_time'] . '.', '/doctor');
            ok('Appointment updated. Your booking reference stays the same: ' . $a['ref']);
            ocm_redirect('/appointments');
        } catch (OcmDomainException $e) {
            $db->rollBack();
            bad($e->getMessage());
        } catch (PDOException $e) {
            $db->rollBack();
            bad('Sorry, this slot was just booked by someone else. Please pick another time.');
        }
    }
    render('Reschedule appointment', ocm_view('patient/modify', ['a' => $a, 'date' => get_in('date', (string)$a['date'])]));
}

function profile_page(): void {
    $u = require_role('patient', 'doctor');
    $db = pdo();
    $prof = $u['role'] === 'doctor' ? doctor_profile((int)$u['id']) : null;
    $deps = $u['role'] === 'doctor' ? $db->query("SELECT * FROM departments ORDER BY name")->fetchAll() : [];
    if (is_post()) {
        verify_csrf();
        $section = post_in('section');
        if ($section === 'info') {
            $first = post_in('first_name'); $last = post_in('last_name');
            $phone = post_in('phone'); $address = post_in('address');
            $dob = post_in('dob'); $gender = post_in('gender');
            if ($first === '' || $last === '') { bad('First and last name are required.'); }
            elseif ($dob !== '' && !valid_date($dob)) { bad('Date of birth is not valid.'); }
            else {
                $st = $db->prepare("UPDATE users SET first_name=?, last_name=?, phone=?, address=?, dob=?, gender=? WHERE id=?");
                $st->execute([$first, $last, $phone !== '' ? $phone : null, $address !== '' ? $address : null, $dob !== '' ? $dob : null, $gender !== '' ? $gender : null, $u['id']]);
                if ($u['role'] === 'doctor') {
                    $st = $db->prepare("UPDATE doctor_profiles SET department_id=?, bio=? WHERE user_id=?");
                    $st->execute([(int)post_in('department_id', '0') ?: null, post_in('bio') !== '' ? post_in('bio') : null, $u['id']]);
                }
                ok('Account updated.');
            }
        } elseif ($section === 'password') {
            $cur = (string)($_POST['current_password'] ?? '');
            $new = (string)($_POST['new_password'] ?? '');
            $conf = (string)($_POST['confirm_password'] ?? '');
            if (!password_verify($cur, $u['password_hash'])) bad('Current password is wrong.');
            elseif (strlen($new) < 6) bad('New password must be at least 6 characters.');
            elseif ($new !== $conf) bad('New passwords do not match.');
            else {
                $st = $db->prepare("UPDATE users SET password_hash=? WHERE id=?");
                $st->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]);
                ok('Password changed.');
            }
        }
        ocm_redirect('/profile');
    }
    render('My Profile', ocm_view('profile', ['u' => $u, 'prof' => $prof, 'deps' => $deps]));
}

function my_enquiries(): void {
    $u = require_role('patient');
    $st = pdo()->prepare("SELECT * FROM enquiries WHERE user_id = ? OR email = ? ORDER BY id DESC");
    $st->execute([$u['id'], $u['email']]);
    render('My Enquiries', ocm_view('patient/enquiries', ['rows' => $st->fetchAll()]));
}
