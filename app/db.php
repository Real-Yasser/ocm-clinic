<?php
// Database access, schema installer and seeder for OCM.

function pdo(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $pdo = new PDO(DB_DSN, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    if (db_driver() === 'sqlite') {
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA journal_mode = WAL');
    } else {
        $pdo->exec("SET NAMES utf8mb4");
    }
    return $pdo;
}

function db_driver(): string {
    return str_starts_with(DB_DSN, 'sqlite:') ? 'sqlite' : 'mysql';
}

function install_schema(PDO $db): void {
    $d = db_driver();
    if ($d === 'sqlite') {
        $db->exec("CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            role TEXT NOT NULL CHECK (role IN ('admin','doctor','patient')),
            first_name TEXT NOT NULL,
            last_name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            dob TEXT,
            gender TEXT,
            phone TEXT,
            address TEXT,
            created_at TEXT NOT NULL
        )");
        $db->exec("CREATE TABLE IF NOT EXISTS departments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL UNIQUE,
            description TEXT
        )");
        $db->exec("CREATE TABLE IF NOT EXISTS doctor_profiles (
            user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
            department_id INTEGER REFERENCES departments(id),
            title TEXT,
            bio TEXT,
            photo TEXT
        )");
        $db->exec("CREATE TABLE IF NOT EXISTS availabilities (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            doctor_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            date TEXT NOT NULL,
            start_time TEXT NOT NULL,
            end_time TEXT NOT NULL,
            UNIQUE (doctor_id, date, start_time)
        )");
        $db->exec("CREATE TABLE IF NOT EXISTS appointments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ref TEXT NOT NULL UNIQUE,
            patient_id INTEGER NOT NULL REFERENCES users(id),
            doctor_id INTEGER NOT NULL REFERENCES users(id),
            availability_id INTEGER UNIQUE REFERENCES availabilities(id),
            date TEXT NOT NULL,
            start_time TEXT NOT NULL,
            end_time TEXT NOT NULL,
            reason TEXT,
            status TEXT NOT NULL DEFAULT 'booked' CHECK (status IN ('booked','cancelled','completed')),
            created_at TEXT NOT NULL
        )");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_appt_patient ON appointments(patient_id, status)");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_appt_doctor ON appointments(doctor_id, status)");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_avail_doctor ON availabilities(doctor_id, date)");
        $db->exec("CREATE TABLE IF NOT EXISTS enquiries (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER REFERENCES users(id),
            name TEXT NOT NULL,
            email TEXT NOT NULL,
            subject TEXT,
            message TEXT NOT NULL,
            reply TEXT,
            replied_at TEXT,
            status TEXT NOT NULL DEFAULT 'open' CHECK (status IN ('open','replied')),
            created_at TEXT NOT NULL
        )");
        $db->exec("CREATE TABLE IF NOT EXISTS topics (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            category TEXT,
            body TEXT NOT NULL,
            image TEXT,
            created_at TEXT NOT NULL
        )");
        $db->exec("CREATE TABLE IF NOT EXISTS meta (k TEXT PRIMARY KEY, v TEXT)");
    } else {
        $db->exec("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            role ENUM('admin','doctor','patient') NOT NULL,
            first_name VARCHAR(60) NOT NULL,
            last_name VARCHAR(60) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            dob DATE NULL,
            gender VARCHAR(10) NULL,
            phone VARCHAR(40) NULL,
            address VARCHAR(255) NULL,
            created_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->exec("CREATE TABLE IF NOT EXISTS departments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL UNIQUE,
            description VARCHAR(255) NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->exec("CREATE TABLE IF NOT EXISTS doctor_profiles (
            user_id INT PRIMARY KEY,
            department_id INT NULL,
            title VARCHAR(120) NULL,
            bio TEXT NULL,
            photo VARCHAR(255) NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (department_id) REFERENCES departments(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->exec("CREATE TABLE IF NOT EXISTS availabilities (
            id INT AUTO_INCREMENT PRIMARY KEY,
            doctor_id INT NOT NULL,
            date DATE NOT NULL,
            start_time VARCHAR(5) NOT NULL,
            end_time VARCHAR(5) NOT NULL,
            UNIQUE KEY uq_slot (doctor_id, date, start_time),
            FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->exec("CREATE TABLE IF NOT EXISTS appointments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ref VARCHAR(20) NOT NULL UNIQUE,
            patient_id INT NOT NULL,
            doctor_id INT NOT NULL,
            availability_id INT NULL UNIQUE,
            date DATE NOT NULL,
            start_time VARCHAR(5) NOT NULL,
            end_time VARCHAR(5) NOT NULL,
            reason VARCHAR(255) NULL,
            status ENUM('booked','cancelled','completed') NOT NULL DEFAULT 'booked',
            created_at DATETIME NOT NULL,
            INDEX idx_patient (patient_id, status),
            INDEX idx_doctor (doctor_id, status),
            FOREIGN KEY (patient_id) REFERENCES users(id),
            FOREIGN KEY (doctor_id) REFERENCES users(id),
            FOREIGN KEY (availability_id) REFERENCES availabilities(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->exec("CREATE TABLE IF NOT EXISTS enquiries (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL,
            subject VARCHAR(150) NULL,
            message TEXT NOT NULL,
            reply TEXT NULL,
            replied_at DATETIME NULL,
            status ENUM('open','replied') NOT NULL DEFAULT 'open',
            created_at DATETIME NOT NULL,
            FOREIGN KEY (user_id) REFERENCES users(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->exec("CREATE TABLE IF NOT EXISTS topics (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(190) NOT NULL,
            category VARCHAR(80) NULL,
            body TEXT NOT NULL,
            image VARCHAR(255) NULL,
            created_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->exec("CREATE TABLE IF NOT EXISTS meta (k VARCHAR(40) PRIMARY KEY, v VARCHAR(255)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}

function now_str(): string { return date('Y-m-d H:i:s'); }

function create_user(PDO $db, string $role, string $first, string $last, string $email, string $password, array $extra = []): int {
    $st = $db->prepare("INSERT INTO users (role, first_name, last_name, email, password_hash, dob, gender, phone, address, created_at)
        VALUES (?,?,?,?,?,?,?,?,?,?)");
    $st->execute([
        $role, $first, $last, strtolower(trim($email)), password_hash($password, PASSWORD_DEFAULT),
        $extra['dob'] ?? null, $extra['gender'] ?? null, $extra['phone'] ?? null, $extra['address'] ?? null, now_str(),
    ]);
    return (int)$db->lastInsertId();
}

function make_slots(PDO $db, int $doctorId, string $date, string $from, string $to, int $minutes = 30): int {
    $st = $db->prepare("INSERT INTO availabilities (doctor_id, date, start_time, end_time) VALUES (?,?,?,?)");
    $t = strtotime("$date $from"); $end = strtotime("$date $to"); $n = 0;
    while ($t + $minutes * 60 <= $end) {
        $s = date('H:i', $t); $e = date('H:i', $t + $minutes * 60);
        try { $st->execute([$doctorId, $date, $s, $e]); $n++; } catch (PDOException $ex) { /* duplicate slot: skip */ }
        $t += $minutes * 60;
    }
    return $n;
}

function seed_db(PDO $db): void {
    $mark = $db->query("SELECT v FROM meta WHERE k='seeded'")->fetchColumn();
    if ($mark) return;

    // Departments
    $deps = [
        ['General Medicine', 'Everyday care, follow-ups and referrals.'],
        ['Cardiology', 'Heart and circulation care.'],
        ['Pediatrics', 'Care for infants, children and teens.'],
        ['Dermatology', 'Skin, hair and nail conditions.'],
        ['Dentistry', 'Teeth, gums and oral health.'],
        ['Orthopedics', 'Bones, joints and muscles.'],
        ['Ophthalmology', 'Eye care and vision.'],
        ['Neurology', 'Brain, spine and nervous system.'],
    ];
    $st = $db->prepare("INSERT INTO departments (name, description) VALUES (?,?)");
    foreach ($deps as $d) $st->execute($d);
    $depId = [];
    foreach ($db->query("SELECT id, name FROM departments") as $r) $depId[$r['name']] = (int)$r['id'];

    // Admin
    create_user($db, 'admin', 'Clinic', 'Administrator', 'admin@ocm.clinic', 'OCM-Adm#27Kp9x', ['phone' => '+970 599 000 001', 'address' => 'Gaza']);

    // Doctors
    $doctors = [
        ['Sara', 'Haddad', 'sara.haddad@ocm.clinic', 'Cardiology', 'Dr.', 'Cardiologist with 9 years of experience in hypertension and preventive cardiology.', 'd1.jpg'],
        ['Ahmad', 'Nasser', 'ahmad.nasser@ocm.clinic', 'General Medicine', 'Dr.', 'Family physician focused on primary care and chronic disease follow-up.', 'd2.jpg'],
        ['Lina', 'Khalil', 'lina.khalil@ocm.clinic', 'Pediatrics', 'Dr.', 'Pediatrician caring for children from birth through adolescence.', 'd3.jpg'],
        ['Omar', 'Saleh', 'omar.saleh@ocm.clinic', 'Dermatology', 'Dr.', 'Dermatologist treating skin, hair and nail conditions.', 'd4.jpg'],
        ['Mona', 'Abed', 'mona.abed@ocm.clinic', 'Dentistry', 'Dr.', 'Dentist covering check-ups, fillings and root canal treatment.', 'd5.jpg'],
        ['Khaled', 'Barakat', 'khaled.barakat@ocm.clinic', 'Orthopedics', 'Dr.', 'Orthopedic surgeon for fractures, joints and sports injuries.', 'd6.jpg'],
        ['Rania', 'Masri', 'rania.masri@ocm.clinic', 'Ophthalmology', 'Dr.', 'Ophthalmologist for vision tests and eye disease.', 'd7.jpg'],
        ['Tareq', 'Hamdan', 'tareq.hamdan@ocm.clinic', 'Neurology', 'Dr.', 'Neurologist for headaches, epilepsy and nerve disorders.', 'd8.jpg'],
    ];
    $p = $db->prepare("INSERT INTO doctor_profiles (user_id, department_id, title, bio, photo) VALUES (?,?,?,?,?)");
    $docIds = [];
    foreach ($doctors as $i => $d) {
        $id = create_user($db, 'doctor', $d[0], $d[1], $d[2], 'OCM-Doc#48Rm3w', [
            'dob' => '198' . ($i % 10) . '-0' . (($i % 9) + 1) . '-1' . ($i % 9),
            'gender' => $i % 2 ? 'male' : 'female',
            'phone' => '+970 599 000 1' . str_pad((string)$i, 2, '0', STR_PAD_LEFT),
            'address' => 'Gaza',
        ]);
        $p->execute([$id, $depId[$d[3]], $d[4], $d[5], $d[6]]);
        $docIds[] = $id;
    }

    // Availability: next 14 days, skip Fridays, 30-minute slots
    $win = [['09:00', '12:00'], ['16:00', '18:00']];
    for ($day = 0; $day < 14; $day++) {
        $date = date('Y-m-d', strtotime("+$day day"));
        if (date('w', strtotime($date)) === '5') continue; // Friday closed
        foreach ($docIds as $i => $did) {
            $w = $win[($day + $i) % 2];
            make_slots($db, $did, $date, $w[0], $w[1], 30);
        }
    }

    // Patients
    $patients = [
        ['Omar', 'Khalil', 'omar.khalil@ocm.clinic', 'OCM-Pat#59Qs7y'],
        ['Huda', 'Salem', 'huda.salem@example.com', 'OCM-Pat#59Qs7y'],
        ['Yousef', 'Awad', 'yousef.awad@example.com', 'OCM-Pat#59Qs7y'],
        ['Mariam', 'Qasem', 'mariam.qasem@example.com', 'OCM-Pat#59Qs7y'],
        ['Bilal', 'Farah', 'bilal.farah@example.com', 'OCM-Pat#59Qs7y'],
        ['Nour', 'Hajjaj', 'nour.hajjaj@example.com', 'OCM-Pat#59Qs7y'],
        ['Salma', 'Zorob', 'salma.zorob@example.com', 'OCM-Pat#59Qs7y'],
        ['Anas', 'Moghayer', 'anas.moghayer@example.com', 'OCM-Pat#59Qs7y'],
    ];
    $patIds = [];
    foreach ($patients as $i => $pt) {
        $patIds[] = create_user($db, 'patient', $pt[0], $pt[1], $pt[2], $pt[3], [
            'dob' => '199' . ($i % 10) . '-0' . (($i % 9) + 1) . '-2' . ($i % 8),
            'gender' => $i % 2 ? 'female' : 'male',
            'phone' => '+970 599 000 2' . str_pad((string)$i, 2, '0', STR_PAD_LEFT),
            'address' => 'Gaza',
        ]);
    }

    // Appointments: book the next few free slots, plus past completed ones
    $slotQ = $db->prepare("SELECT a.id, a.doctor_id, a.date, a.start_time, a.end_time FROM availabilities a
        WHERE a.doctor_id = ? AND a.id NOT IN (SELECT COALESCE(availability_id,0) FROM appointments WHERE availability_id IS NOT NULL)
        ORDER BY a.date, a.start_time LIMIT 1 OFFSET ?");
    $reasons = ['Follow-up visit', 'New symptoms', 'Routine check-up', 'Lab results review', 'Consultation'];
    $ins = $db->prepare("INSERT INTO appointments (ref, patient_id, doctor_id, availability_id, date, start_time, end_time, reason, status, created_at)
        VALUES (?,?,?,?,?,?,?,?,?,?)");
    foreach ($patIds as $i => $pid) {
        $slotQ->execute([$docIds[$i % count($docIds)], intdiv($i, count($docIds))]);
        $s = $slotQ->fetch();
        if (!$s) continue;
        $ref = 'OCM-' . strtoupper(bin2hex(random_bytes(3)));
        $ins->execute([$ref, $pid, (int)$s['doctor_id'], (int)$s['id'], $s['date'], $s['start_time'], $s['end_time'], $reasons[$i % count($reasons)], 'booked', now_str()]);
    }
    // A few past completed appointments (no slot pointer, history only)
    foreach ([0, 1, 2] as $i) {
        $date = date('Y-m-d', strtotime("-" . ($i + 3) . " day"));
        $ref = 'OCM-' . strtoupper(bin2hex(random_bytes(3)));
        $ins->execute([$ref, $patIds[$i], $docIds[$i], null, $date, '10:00', '10:30', 'Past visit', 'completed', $date . ' 08:00:00']);
    }
    // One cancelled example
    $ref = 'OCM-' . strtoupper(bin2hex(random_bytes(3)));
    $ins->execute([$ref, $patIds[3], $docIds[1], null, date('Y-m-d', strtotime('-2 day')), '11:00', '11:30', 'Cancelled by patient', 'cancelled', now_str()]);

    // Enquiries
    $enq = $db->prepare("INSERT INTO enquiries (user_id, name, email, subject, message, reply, replied_at, status, created_at) VALUES (?,?,?,?,?,?,?,?,?)");
    $enq->execute([$patIds[0], 'Omar Khalil', 'omar.khalil@ocm.clinic', 'Lab results', 'When will my blood test results be ready?', 'Results are usually ready within 48 hours. You will be contacted as soon as they arrive.', now_str(), 'replied', now_str()]);
    $enq->execute([$patIds[1], 'Huda Salem', 'huda.salem@example.com', 'Working hours', 'Are you open on Fridays?', null, null, 'open', now_str()]);
    $enq->execute([null, 'Sami Jaber', 'sami.jaber@example.com', 'Insurance', 'Which insurance providers do you accept?', null, null, 'open', now_str()]);

    // Health topics
    $topics = [
        ['Managing High Blood Pressure', 'Heart Health', "High blood pressure often has no symptoms, which is why regular checks matter.\n\n- Check your blood pressure regularly, especially after age 40.\n- Reduce salt: aim for less than one teaspoon per day.\n- Walk at least 30 minutes most days.\n- Take prescribed medication every day, even when you feel well.\n\nSee a doctor if readings stay above 140/90 on several days."],
        ['Child Vaccination Schedule', 'Children', "Vaccines protect children from serious diseases.\n\n- Follow the national immunization schedule from birth.\n- Keep the vaccination card safe and bring it to every visit.\n- Mild fever after a shot is common and usually passes within a day.\n\nAsk our pediatrics team if your child missed any dose."],
        ['Living with Diabetes', 'Chronic Care', "Diabetes is managed day by day.\n\n- Test blood sugar as advised and write down the results.\n- Eat regular meals with whole grains, vegetables and lean protein.\n- Check your feet daily for cuts or sores.\n- Never skip insulin or medication doses.\n\nBook a follow-up if your readings are often too high or too low."],
        ['Mental Health in Difficult Times', 'Wellbeing', "Stress and anxiety are natural reactions to hard circumstances.\n\n- Keep a simple daily routine and regular sleep hours.\n- Stay connected with family and friends.\n- Limit distressing news to set times of day.\n- Breathing exercises can calm panic within minutes.\n\nReaching out for help is a sign of strength. Our doctors can refer you to support."],
        ['First Aid Basics Everyone Should Know', 'Emergency', "Simple first aid saves lives.\n\n- For bleeding: press firmly on the wound with a clean cloth.\n- For burns: cool with running water for 10-20 minutes, no creams.\n- For choking: encourage coughing; if ineffective, give back blows.\n- For fainting: lay the person down and raise their legs.\n\nIn an emergency, call your local emergency number first."],
        ['Healthy Eating on a Budget', 'Nutrition', "Good nutrition does not have to be expensive.\n\n- Build meals around lentils, beans, eggs and seasonal vegetables.\n- Drink water instead of sweetened drinks.\n- Prepare larger batches and freeze portions.\n- Wash fruits and vegetables well before eating.\n\nSmall daily choices add up to better long-term health."],
    ];
    $tq = $db->prepare("INSERT INTO topics (title, category, body, image, created_at) VALUES (?,?,?,?,?)");
    $topicImgs = ['t1.jpg', 't2.jpg', 't3.jpg', 't4.jpg', 't5.jpg', 't6.jpg'];
    foreach ($topics as $ti => $t) $tq->execute([$t[0], $t[1], $t[2], $topicImgs[$ti] ?? null, now_str()]);

    $db->prepare("INSERT INTO meta (k, v) VALUES ('seeded', ?)")->execute([now_str()]);
}
