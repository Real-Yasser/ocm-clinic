<?php
// Public pages: landing, search, topics, contact/enquiry, auth.

function home(): void {
    $cu = current_user();
    if ($cu && $cu['role'] === 'doctor') ocm_redirect('/doctor');
    $db = pdo();
    $deps = $db->query("SELECT * FROM departments ORDER BY name")->fetchAll();
    $docs = $db->query("SELECT u.*, dp.title, dp.bio, dp.photo, d.name AS department FROM users u
        JOIN doctor_profiles dp ON dp.user_id = u.id
        LEFT JOIN departments d ON d.id = dp.department_id
        WHERE u.role='doctor' ORDER BY u.first_name LIMIT 6")->fetchAll();
    $docs = enrich_doctors($docs);
    $topics = $db->query("SELECT * FROM topics ORDER BY id DESC LIMIT 3")->fetchAll();
    $stats = [
        'doctors' => (int)$db->query("SELECT COUNT(*) FROM users WHERE role='doctor'")->fetchColumn(),
        'departments' => (int)$db->query("SELECT COUNT(*) FROM departments")->fetchColumn(),
        'appointments' => (int)$db->query("SELECT COUNT(*) FROM appointments")->fetchColumn(),
    ];
    render('Online Clinic Management', ocm_view('home', ['deps' => $deps, 'docs' => $docs, 'topics' => $topics, 'stats' => $stats]));
}

function topics_list(): void {
    $topics = pdo()->query("SELECT * FROM topics ORDER BY category, id")->fetchAll();
    render('Health Library', ocm_view('topics', ['topics' => $topics]));
}

function topic_show(int $id): void {
    $st = pdo()->prepare("SELECT * FROM topics WHERE id = ?");
    $st->execute([$id]);
    $t = $st->fetch();
    if (!$t) { http_response_code(404); render('Not found', ocm_view('error', ['code' => 404, 'message' => 'This health topic does not exist.'])); return; }
    render($t['title'], ocm_view('topic', ['t' => $t]));
}

function doctors_search(): void {
    $db = pdo();
    $q = get_in('q');
    $dep = (int)get_in('dep', '0');
    $gender = get_in('gender');
    $minRating = (float)get_in('rating', '0');
    $avail = get_in('avail', 'any');
    $sort = get_in('sort', 'name');
    if (!in_array($sort, ['name', 'soonest', 'rating'], true)) $sort = 'name';
    if (!in_array($avail, ['any', 'today', '3', '7'], true)) $avail = 'any';
    $deps = $db->query("SELECT * FROM departments ORDER BY name")->fetchAll();
    $sql = "SELECT u.*, dp.title, dp.bio, dp.photo, d.name AS department FROM users u
        JOIN doctor_profiles dp ON dp.user_id = u.id
        LEFT JOIN departments d ON d.id = dp.department_id
        WHERE u.role='doctor'";
    $args = [];
    if ($q !== '') { $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR d.name LIKE ? OR dp.bio LIKE ?)"; $args[] = "%$q%"; $args[] = "%$q%"; $args[] = "%$q%"; $args[] = "%$q%"; }
    if ($dep > 0) { $sql .= " AND dp.department_id = ?"; $args[] = $dep; }
    if (in_array($gender, ['male', 'female'], true)) { $sql .= " AND u.gender = ?"; $args[] = $gender; }
    $sql .= " ORDER BY u.first_name, u.last_name";
    $st = $db->prepare($sql);
    $st->execute($args);
    $docs = enrich_doctors($st->fetchAll());
    if ($minRating > 0) $docs = array_values(array_filter($docs, fn($d) => $d['rating_count'] > 0 && $d['avg_rating'] >= $minRating));
    if ($avail !== 'any') {
        $limit = $avail === 'today' ? date('Y-m-d') : date('Y-m-d', strtotime('+' . (int)$avail . ' day'));
        $docs = array_values(array_filter($docs, fn($d) => $d['next_slot'] && $d['next_slot']['date'] <= $limit));
    }
    if ($sort === 'rating') usort($docs, fn($a, $b) => [$b['avg_rating'], $b['rating_count']] <=> [$a['avg_rating'], $a['rating_count']]);
    if ($sort === 'soonest') usort($docs, fn($a, $b) => [$a['next_slot'] ? $a['next_slot']['date'] . $a['next_slot']['start_time'] : '9999'] <=> [$b['next_slot'] ? $b['next_slot']['date'] . $b['next_slot']['start_time'] : '9999']);
    render('Find a Doctor', ocm_view('doctors', ['docs' => $docs, 'deps' => $deps, 'q' => $q, 'dep' => $dep,
        'gender' => $gender, 'minRating' => $minRating, 'avail' => $avail, 'sort' => $sort]));
}

function doctor_show(int $id): void {
    $db = pdo();
    $st = $db->prepare("SELECT u.*, dp.title, dp.bio, dp.photo, d.name AS department, d.id AS department_id FROM users u
        JOIN doctor_profiles dp ON dp.user_id = u.id
        LEFT JOIN departments d ON d.id = dp.department_id
        WHERE u.id = ? AND u.role='doctor'");
    $st->execute([$id]);
    $doc = $st->fetch();
    if (!$doc) { http_response_code(404); render('Not found', ocm_view('error', ['code' => 404, 'message' => 'This doctor does not exist.'])); return; }
    $doc = enrich_doctors([$doc])[0];
    $rv = $db->prepare("SELECT r.*, u.first_name, u.last_name FROM reviews r JOIN users u ON u.id = r.patient_id WHERE r.doctor_id = ? ORDER BY r.created_at DESC, r.id DESC LIMIT 20");
    $rv->execute([$id]);
    render($doc['title'] . ' ' . $doc['first_name'] . ' ' . $doc['last_name'], ocm_view('doctor_show', ['doc' => $doc, 'reviews' => $rv->fetchAll()]));
}

// JSON: free slots for a doctor on a date (used by the booking widget)
function api_slots(): void {
    $doctorId = (int)get_in('doctor_id', '0');
    $date = get_in('date');
    if (!$doctorId || !valid_date($date)) json_out(['error' => 'Bad request'], 400);
    $st = pdo()->prepare("SELECT a.id, a.start_time, a.end_time FROM availabilities a
        WHERE a.doctor_id = ? AND a.date = ?
          AND a.id NOT IN (SELECT COALESCE(availability_id, 0) FROM appointments WHERE availability_id IS NOT NULL)
        ORDER BY a.start_time");
    $st->execute([$doctorId, $date]);
    json_out(['date' => $date, 'slots' => $st->fetchAll()]);
}

function contact(): void {
    $u = current_user();
    if (is_post()) {
        verify_csrf();
        $name = $u ? $u['first_name'] . ' ' . $u['last_name'] : post_in('name');
        $email = $u ? $u['email'] : post_in('email');
        $subject = post_in('subject');
        $message = post_in('message');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            bad('Please enter a valid name and email address.');
        } elseif ($message === '') {
            bad('Please write your enquiry message.');
        } else {
            $st = pdo()->prepare("INSERT INTO enquiries (user_id, name, email, subject, message, status, created_at) VALUES (?,?,?,?,?,'open',?)");
            $st->execute([$u['id'] ?? null, $name, strtolower($email), $subject !== '' ? $subject : null, $message, now_str()]);
            notify_admins('New enquiry from ' . $name . ($subject !== '' ? ': ' . mb_substr($subject, 0, 60) : '.'), '/admin/enquiries');
            ok('Enquiry sent. The clinic team will reply to your email.');
            ocm_redirect($u && $u['role'] === 'patient' ? '/my-enquiries' : '/contact');
        }
    }
    render('Contact & Enquiries', ocm_view('contact', ['u' => $u]));
}

// ---------- Auth ----------

function login_page(): void {
    if (current_user()) ocm_redirect(home_for(current_user()));
    $old = '';
    if (is_post()) {
        verify_csrf();
        $old = post_in('email');
        if (attempt_login($old, (string)($_POST['password'] ?? ''))) {
            ok('Login successful. Welcome back!');
            ocm_redirect(home_for(current_user()));
        }
        bad('Wrong email or password. Please try again.');
    }
    render('Log in', ocm_view('auth/login', ['old' => $old]));
}

function logout_page(): void {
    logout();
    ok('You have been logged out.');
    ocm_redirect('/login');
}

function register_page(): void {
    if (current_user()) ocm_redirect(home_for(current_user()));
    $deps = pdo()->query("SELECT * FROM departments ORDER BY name")->fetchAll();
    $errors = [];
    $old = ['role' => get_in('as') === 'doctor' ? 'doctor' : 'patient'];
    if (is_post()) {
        verify_csrf();
        $role = post_in('role') === 'doctor' ? 'doctor' : 'patient';
        $old = [
            'role' => $role,
            'first_name' => post_in('first_name'),
            'last_name' => post_in('last_name'),
            'email' => post_in('email'),
            'dob' => post_in('dob'),
            'gender' => post_in('gender'),
            'phone' => post_in('phone'),
            'address' => post_in('address'),
            'department_id' => (int)post_in('department_id', '0'),
        ];
        $pw = (string)($_POST['password'] ?? '');
        $pw2 = (string)($_POST['password_confirm'] ?? '');
        if ($old['first_name'] === '' || $old['last_name'] === '') $errors[] = 'First and last name are required.';
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        if (strlen($pw) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($pw !== $pw2) $errors[] = 'Password and confirm password do not match.';
        if ($old['dob'] !== '' && !valid_date($old['dob'])) $errors[] = 'Date of birth is not valid.';
        if ($role === 'doctor' && $old['department_id'] <= 0) $errors[] = 'Please choose a department.';
        if (!$errors) {
            $st = pdo()->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
            $st->execute([strtolower($old['email'])]);
            if ((int)$st->fetchColumn() > 0) $errors[] = 'This email has been used before. Try logging in instead.';
        }
        if (!$errors) {
            $id = create_user(pdo(), $role, $old['first_name'], $old['last_name'], $old['email'], $pw, $old);
            if ($role === 'doctor') {
                $st = pdo()->prepare("INSERT INTO doctor_profiles (user_id, department_id, title, bio) VALUES (?,?,?,?)");
                $st->execute([$id, $old['department_id'], 'Dr.', post_in('bio') !== '' ? post_in('bio') : null]);
            }
            attempt_login($old['email'], $pw);
            ok('Registration successful. Welcome to ' . APP_SHORT . '!');
            ocm_redirect(home_for(current_user()));
        }
    }
    render('Create an account', ocm_view('auth/register', ['deps' => $deps, 'errors' => $errors, 'old' => $old]));
}
