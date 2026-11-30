<?php
// Admin area: dashboard, users, appointments, enquiries, topics, departments.

function admin_dashboard(): void {
    require_role('admin');
    $db = pdo();
    $stats = [
        'patients' => (int)$db->query("SELECT COUNT(*) FROM users WHERE role='patient'")->fetchColumn(),
        'doctors' => (int)$db->query("SELECT COUNT(*) FROM users WHERE role='doctor'")->fetchColumn(),
        'today' => (int)$db->query("SELECT COUNT(*) FROM appointments WHERE status='booked' AND date = " . $db->quote(date('Y-m-d')))->fetchColumn(),
        'upcoming' => (int)$db->query("SELECT COUNT(*) FROM appointments WHERE status='booked' AND date >= " . $db->quote(date('Y-m-d')))->fetchColumn(),
        'open_enquiries' => (int)$db->query("SELECT COUNT(*) FROM enquiries WHERE status='open'")->fetchColumn(),
        'topics' => (int)$db->query("SELECT COUNT(*) FROM topics")->fetchColumn(),
    ];
    $recent = $db->query("SELECT a.*, pu.first_name AS pfirst, pu.last_name AS plast, du.first_name AS dfirst, du.last_name AS dlast
        FROM appointments a JOIN users pu ON pu.id = a.patient_id JOIN users du ON du.id = a.doctor_id
        ORDER BY a.created_at DESC LIMIT 8")->fetchAll();
    // Chart data
    $byDep = $db->query("SELECT d.name AS label, COUNT(a.id) AS c FROM departments d
        LEFT JOIN doctor_profiles dp ON dp.department_id = d.id
        LEFT JOIN appointments a ON a.doctor_id = dp.user_id AND a.status != 'cancelled'
        GROUP BY d.id, d.name ORDER BY c DESC, d.name")->fetchAll();
    $from = date('Y-m-d', strtotime('-13 day')); $to = date('Y-m-d', strtotime('+6 day'));
    $perDay = [];
    foreach ($db->query("SELECT date, status, COUNT(*) AS c FROM appointments WHERE date BETWEEN " . $db->quote($from) . " AND " . $db->quote($to) . " GROUP BY date, status")->fetchAll() as $r)
        $perDay[$r['date']][$r['status']] = (int)$r['c'];
    $days = []; $series = ['completed' => [], 'booked' => [], 'cancelled' => []];
    for ($i = 0; $i < 20; $i++) {
        $d = date('Y-m-d', strtotime("$from +$i day")); $days[] = $d;
        foreach ($series as $k => $_) $series[$k][] = $perDay[$d][$k] ?? 0;
    }
    $status = ['completed' => 0, 'booked' => 0, 'cancelled' => 0];
    foreach ($db->query("SELECT status, COUNT(*) AS c FROM appointments GROUP BY status")->fetchAll() as $r) $status[$r['status']] = (int)$r['c'];
    $ratings = $db->query("SELECT u.first_name, u.last_name, AVG(r.rating) AS avg_r FROM reviews r JOIN users u ON u.id = r.doctor_id GROUP BY u.id, u.first_name, u.last_name ORDER BY avg_r DESC, u.first_name")->fetchAll();
    $charts = ['byDep' => $byDep, 'days' => $days, 'series' => $series, 'status' => $status, 'ratings' => $ratings];
    render('Admin Dashboard', ocm_view('admin/dashboard', ['stats' => $stats, 'recent' => $recent, 'charts' => $charts]));
}

function admin_users(): void {
    require_role('admin');
    $db = pdo();
    $role = get_in('role');
    $q = get_in('q');
    $sql = "SELECT u.*, d.name AS department FROM users u
        LEFT JOIN doctor_profiles dp ON dp.user_id = u.id
        LEFT JOIN departments d ON d.id = dp.department_id WHERE 1=1";
    $args = [];
    if (in_array($role, ['admin', 'doctor', 'patient'], true)) { $sql .= " AND u.role = ?"; $args[] = $role; }
    if ($q !== '') { $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)"; $args = array_merge($args, ["%$q%", "%$q%", "%$q%"]); }
    $sql .= " ORDER BY u.role, u.first_name";
    $st = $db->prepare($sql);
    $st->execute($args);
    render('Manage Users', ocm_view('admin/users', ['rows' => $st->fetchAll(), 'role' => $role, 'q' => $q]));
}

function admin_user_form(?int $id = null): void {
    require_role('admin');
    $db = pdo();
    $deps = $db->query("SELECT * FROM departments ORDER BY name")->fetchAll();
    $u = null; $prof = null;
    if ($id) {
        $st = $db->prepare("SELECT * FROM users WHERE id = ?");
        $st->execute([$id]);
        $u = $st->fetch();
        if (!$u) { bad('User not found.'); ocm_redirect('/admin/users'); }
        if ($u['role'] === 'doctor') $prof = doctor_profile((int)$u['id']);
    }
    $errors = [];
    if (is_post()) {
        verify_csrf();
        $role = post_in('role');
        if ($id) $role = $u['role']; // role is fixed once created
        if (!in_array($role, ['admin', 'doctor', 'patient'], true)) $role = 'patient';
        $first = post_in('first_name'); $last = post_in('last_name'); $email = post_in('email');
        $dob = post_in('dob'); $gender = post_in('gender'); $phone = post_in('phone'); $address = post_in('address');
        $pw = (string)($_POST['password'] ?? '');
        if ($first === '' || $last === '') $errors[] = 'First and last name are required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        if (!$id && strlen($pw) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($id && $pw !== '' && strlen($pw) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($dob !== '' && !valid_date($dob)) $errors[] = 'Date of birth is not valid.';
        if ($role === 'doctor' && (int)post_in('department_id', '0') <= 0) $errors[] = 'Please choose a department for the doctor.';
        $st = $db->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?");
        $st->execute([strtolower($email), $id ?? 0]);
        if ((int)$st->fetchColumn() > 0) $errors[] = 'This email is already used by another account.';
        if (!$errors) {
            if ($id) {
                $sql = "UPDATE users SET first_name=?, last_name=?, email=?, dob=?, gender=?, phone=?, address=?" . ($pw !== '' ? ", password_hash=?" : "") . " WHERE id=?";
                $args = [$first, $last, strtolower($email), $dob !== '' ? $dob : null, $gender !== '' ? $gender : null, $phone !== '' ? $phone : null, $address !== '' ? $address : null];
                if ($pw !== '') $args[] = password_hash($pw, PASSWORD_DEFAULT);
                $args[] = $id;
                $db->prepare($sql)->execute($args);
                if ($role === 'doctor') {
                    $db->prepare("UPDATE doctor_profiles SET department_id=?, title=?, bio=? WHERE user_id=?")
                        ->execute([(int)post_in('department_id', '0') ?: null, post_in('title') !== '' ? post_in('title') : 'Dr.', post_in('bio') !== '' ? post_in('bio') : null, $id]);
                }
                ok('User updated.');
            } else {
                $newId = create_user($db, $role, $first, $last, $email, $pw, ['dob' => $dob, 'gender' => $gender, 'phone' => $phone, 'address' => $address]);
                if ($role === 'doctor') {
                    $db->prepare("INSERT INTO doctor_profiles (user_id, department_id, title, bio) VALUES (?,?,?,?)")
                        ->execute([$newId, (int)post_in('department_id'), post_in('title') !== '' ? post_in('title') : 'Dr.', post_in('bio') !== '' ? post_in('bio') : null]);
                }
                ok('User added.');
            }
            ocm_redirect('/admin/users');
        }
    }
    render($id ? 'Edit User' : 'Add User', ocm_view('admin/user_form', ['u' => $u, 'prof' => $prof, 'deps' => $deps, 'errors' => $errors]));
}

function admin_user_delete(int $id): void {
    $me = require_role('admin');
    verify_csrf();
    $db = pdo();
    if ((int)$me['id'] === $id) { bad('You cannot delete your own account.'); ocm_redirect('/admin/users'); }
    $st = $db->prepare("SELECT * FROM users WHERE id = ?");
    $st->execute([$id]);
    $u = $st->fetch();
    if (!$u) { bad('User not found.'); ocm_redirect('/admin/users'); }
    $db->beginTransaction();
    try {
        // Remove this user's appointments first (history tied to them), then the user.
        $db->prepare("DELETE FROM appointments WHERE patient_id = ? OR doctor_id = ?")->execute([$id, $id]);
        $db->prepare("DELETE FROM availabilities WHERE doctor_id = ?")->execute([$id]);
        $db->prepare("DELETE FROM doctor_profiles WHERE user_id = ?")->execute([$id]);
        $db->prepare("UPDATE enquiries SET user_id = NULL WHERE user_id = ?")->execute([$id]);
        $db->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
        $db->commit();
        ok('User ' . $u['first_name'] . ' ' . $u['last_name'] . ' has been deleted.');
    } catch (PDOException $e) {
        $db->rollBack();
        bad('Could not delete this user.');
    }
    ocm_redirect('/admin/users');
}

function admin_appointments(): void {
    require_role('admin');
    $db = pdo();
    $upcoming = $db->query("SELECT a.*, pu.first_name AS pfirst, pu.last_name AS plast, du.first_name AS dfirst, du.last_name AS dlast
        FROM appointments a JOIN users pu ON pu.id = a.patient_id JOIN users du ON du.id = a.doctor_id
        WHERE a.date >= " . $db->quote(date('Y-m-d')) . " ORDER BY a.date, a.start_time")->fetchAll();
    $past = $db->query("SELECT a.*, pu.first_name AS pfirst, pu.last_name AS plast, du.first_name AS dfirst, du.last_name AS dlast
        FROM appointments a JOIN users pu ON pu.id = a.patient_id JOIN users du ON du.id = a.doctor_id
        WHERE a.date < " . $db->quote(date('Y-m-d')) . " ORDER BY a.date DESC LIMIT 50")->fetchAll();
    render('Appointments', ocm_view('admin/appointments', ['upcoming' => $upcoming, 'past' => $past]));
}

function admin_delete_past(): void {
    require_role('admin');
    verify_csrf();
    $n = pdo()->exec("DELETE FROM appointments WHERE date < " . pdo()->quote(date('Y-m-d')));
    ok("Deleted $n past appointment(s) from the system.");
    ocm_redirect('/admin/appointments');
}

function admin_delete_appointment(int $id): void {
    require_role('admin');
    verify_csrf();
    pdo()->prepare("DELETE FROM appointments WHERE id = ?")->execute([$id]);
    ok('Appointment deleted.');
    ocm_redirect('/admin/appointments');
}

function admin_enquiries(): void {
    require_role('admin');
    $rows = pdo()->query("SELECT * FROM enquiries ORDER BY status = 'replied', id DESC")->fetchAll();
    render('Enquiries', ocm_view('admin/enquiries', ['rows' => $rows]));
}

function admin_enquiry_reply(int $id): void {
    require_role('admin');
    verify_csrf();
    $db = pdo();
    $st = $db->prepare("SELECT * FROM enquiries WHERE id = ?");
    $st->execute([$id]);
    $e = $st->fetch();
    if (!$e) { bad('Enquiry not found.'); ocm_redirect('/admin/enquiries'); }
    $reply = post_in('reply');
    if ($reply === '') { bad('Reply cannot be empty.'); ocm_redirect('/admin/enquiries'); }
    $db->prepare("UPDATE enquiries SET reply=?, replied_at=?, status='replied' WHERE id=?")->execute([$reply, now_str(), $id]);
    send_mail($e['email'], 'Re: ' . ($e['subject'] ?: 'Your enquiry'),
        "Dear {$e['name']},\n\nThank you for contacting " . APP_SHORT . ".\n\n$reply\n\nKind regards,\n" . APP_SHORT . " team");
    if (!empty($e['user_id'])) notify((int)$e['user_id'], 'The clinic replied to your enquiry' . ($e['subject'] ? ': ' . mb_substr($e['subject'], 0, 60) : '.'), '/my-enquiries');
    ok('Reply saved. The patient sees it in the site notifications and My enquiries.');
    ocm_redirect('/admin/enquiries');
}

function admin_enquiry_delete(int $id): void {
    require_role('admin');
    verify_csrf();
    pdo()->prepare("DELETE FROM enquiries WHERE id = ?")->execute([$id]);
    ok('Enquiry deleted.');
    ocm_redirect('/admin/enquiries');
}

function admin_topics(): void {
    require_role('admin');
    $db = pdo();
    if (is_post()) {
        verify_csrf();
        $action = post_in('action');
        if ($action === 'add') {
            $title = post_in('title'); $cat = post_in('category'); $body = post_in('body');
            if ($title === '' || $body === '') bad('Title and content are required.');
            else {
                $db->prepare("INSERT INTO topics (title, category, body, created_at) VALUES (?,?,?,?)")
                    ->execute([$title, $cat !== '' ? $cat : null, $body, now_str()]);
                ok('Health topic added.');
            }
        } elseif ($action === 'delete') {
            $db->prepare("DELETE FROM topics WHERE id = ?")->execute([(int)post_in('id', '0')]);
            ok('Health topic deleted.');
        }
        ocm_redirect('/admin/topics');
    }
    render('Health Topics', ocm_view('admin/topics', ['rows' => $db->query("SELECT * FROM topics ORDER BY id DESC")->fetchAll()]));
}

function admin_departments(): void {
    require_role('admin');
    $db = pdo();
    if (is_post()) {
        verify_csrf();
        $action = post_in('action');
        if ($action === 'add') {
            $name = post_in('name'); $desc = post_in('description');
            if ($name === '') bad('Department name is required.');
            else {
                try {
                    $db->prepare("INSERT INTO departments (name, description) VALUES (?,?)")->execute([$name, $desc !== '' ? $desc : null]);
                    ok('Department added.');
                } catch (PDOException $e) { bad('A department with this name already exists.'); }
            }
        } elseif ($action === 'delete') {
            $did = (int)post_in('id', '0');
            $st = $db->prepare("SELECT COUNT(*) FROM doctor_profiles WHERE department_id = ?");
            $st->execute([$did]);
            if ((int)$st->fetchColumn() > 0) bad('This department has doctors assigned. Reassign them first.');
            else { $db->prepare("DELETE FROM departments WHERE id = ?")->execute([$did]); ok('Department deleted.'); }
        }
        ocm_redirect('/admin/departments');
    }
    $rows = $db->query("SELECT d.*, (SELECT COUNT(*) FROM doctor_profiles dp WHERE dp.department_id = d.id) AS doctors FROM departments d ORDER BY d.name")->fetchAll();
    render('Departments', ocm_view('admin/departments', ['rows' => $rows]));
}
