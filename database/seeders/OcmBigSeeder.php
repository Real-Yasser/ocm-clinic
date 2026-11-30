<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use PDO;

// Large realistic dataset: 40 doctors, 800 patients, ~4k appointments (12 weeks back + 4 forward),
// visits, prescriptions, reviews, reports, enquiries, messages, notifications.
// Staged via meta markers: every stage is idempotent and safe to re-run after a timeout.
class OcmBigSeeder extends Seeder
{
    private PDO $db;
    private string $hashDoc;
    private string $hashPat;
    private array $docIds = [];
    private array $patIds = [];
    private $insUser;
    private $insAppt;

    private const MALE = ['Ahmad','Mohammed','Mahmoud','Omar','Khaled','Yousef','Tareq','Bilal','Anas','Sami','Fadi','Hani','Ibrahim','Karim','Majed','Nasser','Qasem','Rami','Salem','Tamer','Waleed','Zaid','Adnan','Basel','Dawoud','Emad','Fares','Ghassan','Hatem','Iyad','Jamal','Laith','Munir','Nidal','Othman','Rashid','Sharif','Talal','Yazan','Zuhair'];
    private const FEMALE = ['Sara','Lina','Mona','Rania','Huda','Mariam','Nour','Salma','Amina','Dalia','Rima','Hala','Nadia','Samar','Lubna','Maysa','Abeer','Dima','Faten','Ghada','Iman','Jumana','Khawla','Lamia','Maha','Nisreen','Randa','Sawsan','Taghreed','Wafa','Yasmin','Zeina','Asma','Bushra','Duha','Fatima','Hanan','Isra','Jihad','Kholoud'];
    private const FAMILY = ['Haddad','Nasser','Khalil','Saleh','Abed','Barakat','Masri','Hamdan','Awad','Qasem','Farah','Hajjaj','Zorob','Moghayer','Jaber','Abu Shamala','Al-Alami','Dweikat','Shaheen','Tahboub','Kanaan','Daraghmeh','Qadri','Shtayeh','Nabulsi','Jaafari','Rimawi','Odeh','Abu Awwad','Khader','Salem','Taha','Hammad','Qawasmi','Skafi','Amro','Dajani','Khalaf','Zaben','Ashour'];

    private const DEPTS = ['General Medicine','Cardiology','Pediatrics','Dermatology','Dentistry','Orthopedics','Ophthalmology','Neurology'];

    private const TITLES = [
        'General Medicine' => 'Family physician providing primary care and chronic disease follow-up.',
        'Cardiology' => 'Cardiologist experienced in hypertension, arrhythmias and preventive cardiology.',
        'Pediatrics' => 'Pediatrician caring for children from birth through adolescence.',
        'Dermatology' => 'Dermatologist treating skin, hair and nail conditions.',
        'Dentistry' => 'Dentist covering check-ups, fillings, root canal treatment and extractions.',
        'Orthopedics' => 'Orthopedic specialist for fractures, joints, spine and sports injuries.',
        'Ophthalmology' => 'Ophthalmologist for vision testing, eye disease and post-operative care.',
        'Neurology' => 'Neurologist for headaches, epilepsy, nerve and movement disorders.',
    ];

    private const REASONS = ['Follow-up visit','New symptoms','Routine check-up','Lab results review','Consultation','Vaccination advice','Persistent headache','Back pain','Blood pressure check','Medication refill','Skin rash','Eye examination','Tooth pain','Child fever','Joint pain','Dizziness'];

    private const DX = [
        ['Mild seasonal allergy', 'Symptoms are mild. Advised to avoid dust and keep windows closed in the morning. Review in two weeks if no improvement.', [['Cetirizine', '10 mg once daily', 'Take in the evening for 10 days']]],
        ['Viral upper respiratory infection', 'Rest, fluids and steam inhalation. No antibiotics needed at this stage.', [['Paracetamol', '500 mg every 8 hours', 'Only if fever or pain'], ['Saline nasal spray', '2 sprays each side', 'Three times daily for 5 days']]],
        ['Vitamin D deficiency', 'Blood test shows low vitamin D. Advised short daily sun exposure and supplements. Repeat test in 3 months.', [['Vitamin D3', '2000 IU once daily', 'Take with a meal for 12 weeks']]],
        ['Tension headache', 'Related to stress and long screen time. Advised regular breaks, water and a steady sleep routine.', [['Ibuprofen', '400 mg when needed', 'Maximum 3 times a day, with food']]],
        ['Mild hypertension', 'Blood pressure 145/92 at the clinic. Reduce salt, walk daily, check pressure at home and bring the log next visit.', [['Amlodipine', '5 mg once daily', 'Morning, long-term until review']]],
        ['Routine check-up: healthy', 'All measurements are in the normal range. No treatment needed. Annual check-up recommended.', []],
        ['Lower back strain', 'Muscle strain after lifting. Gentle stretching and heat. Avoid heavy lifting for two weeks.', [['Diclofenac gel', 'Apply a thin layer', 'Twice daily for 7 days']]],
        ['Iron deficiency anemia', 'Fatigue with low hemoglobin. Iron-rich diet and supplements; repeat blood count in 6 weeks.', [['Ferrous sulfate', '325 mg once daily', 'Take with orange juice, away from tea and dairy']]],
        ['Acute gastritis', 'Burning stomach pain after meals. Avoid spicy food and coffee for two weeks.', [['Omeprazole', '20 mg once daily', 'Before breakfast for 14 days']]],
        ['Allergic conjunctivitis', 'Itchy red eyes, seasonal pattern. Cold compresses and drops; avoid rubbing.', [['Olopatadine eye drops', '1 drop each eye', 'Twice daily for 10 days']]],
        ['Dental caries (molar)', 'Cavity in lower right molar. Filling done today; avoid chewing on that side for 24 hours.', [['Paracetamol', '500 mg if pain', 'Up to 3 times daily for 2 days']]],
        ['Eczema flare', 'Dry itchy patches on arms. Moisturize twice daily and use the cream on flares only.', [['Hydrocortisone 1% cream', 'Thin layer on affected areas', 'Twice daily for 7 days, then stop']]],
    ];

    private const REVIEW_COMMENTS = [
        [5, 'Very kind and explained everything clearly. Thank you!'],
        [5, 'Short waiting time and a very professional doctor.'],
        [4, 'Good consultation, the clinic is well organized.'],
        [5, 'The booking was easy and the doctor listened carefully.'],
        [4, 'Helpful advice. I would book again.'],
        [3, 'Good doctor, but the visit felt a little rushed.'],
        [5, 'Excellent care for my child. Patient and gentle.'],
        [4, 'Clear explanation of the treatment plan.'],
        [5, 'Highly recommended.'],
        [2, 'The appointment started late.'],
        [5, 'The doctor followed up after the visit. Great care.'],
        [4, 'Professional and on time.'],
    ];

    private const REPORT_TITLES = ['Blood test results', 'X-ray report', 'Blood pressure log review', 'Allergy panel results', 'ECG report', 'Ultrasound report', 'HbA1c results', 'Vision test report'];

    public function run(): void
    {
        $this->db = pdo();
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        @set_time_limit(280);
        $this->hashDoc = password_hash(OcmBaseSeeder::doctorPw(), PASSWORD_DEFAULT);
        $this->hashPat = password_hash(OcmBaseSeeder::patientPw(), PASSWORD_DEFAULT);
        $this->insUser = $this->db->prepare("INSERT INTO users (role, first_name, last_name, email, password_hash, dob, gender, phone, address, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $this->insAppt = $this->db->prepare("INSERT INTO appointments (ref, patient_id, doctor_id, availability_id, date, start_time, end_time, reason, status, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)");
        mt_srand(42195);

        $this->stageDoctors();
        $this->stagePatients();
        $this->loadIds();
        $this->stageAvailability();
        $this->stagePastAppointments();
        $this->stageFutureAppointments();
        $this->stageRecords();
        $this->stageReviews();
        $this->stageReports();
        $this->stageEnquiries();
        $this->stageMessages();
        $this->stageNotifications();
    }

    private function done(string $stage): bool
    {
        $st = $this->db->prepare("SELECT v FROM meta WHERE k = ?");
        $st->execute(['big_' . $stage]);
        return (bool)$st->fetchColumn();
    }

    private function mark(string $stage): void
    {
        $this->db->prepare("INSERT INTO meta (k, v) VALUES (?, ?)")->execute(['big_' . $stage, now_str()]);
    }

    private function stage(string $stage, callable $fn): void
    {
        if ($this->done($stage)) return;
        $this->db->beginTransaction();
        $fn();
        $this->mark($stage);
        $this->db->commit();
    }

    private function stageDoctors(): void
    {
        $this->stage('doctors', function () {
            $have = (int)$this->db->query("SELECT COUNT(*) FROM users WHERE role='doctor'")->fetchColumn();
            $depRows = $this->db->query("SELECT id, name FROM departments")->fetchAll(PDO::FETCH_KEY_PAIR);
            $prof = $this->db->prepare("INSERT INTO doctor_profiles (user_id, department_id, title, bio, photo) VALUES (?,?,?,?,?)");
            $used = array_flip($this->db->query("SELECT email FROM users")->fetchAll(PDO::FETCH_COLUMN));
            $years = ['four', 'six', 'eight', 'ten', 'twelve', 'fifteen'];
            $cities = ['Nablus', 'Ramallah', 'Jenin', 'Tulkarm', 'Hebron', 'Gaza'];
            $i = $have;
            while ((int)$this->db->query("SELECT COUNT(*) FROM users WHERE role='doctor'")->fetchColumn() < 40) {
                $dept = self::DEPTS[$i % 8];
                $female = $i % 2 === 0;
                $first = $female ? self::FEMALE[array_rand(self::FEMALE)] : self::MALE[array_rand(self::MALE)];
                $last = self::FAMILY[array_rand(self::FAMILY)];
                $email = strtolower($first . '.' . $last) . '@ocm.clinic';
                $email = preg_replace('/[^a-z.@]/', '', str_replace(' ', '', $email));
                if (isset($used[$email])) { $email = str_replace('@', $i . '@', $email); }
                if (isset($used[$email])) { $i++; continue; }
                $used[$email] = 1;
                $this->insUser->execute(['doctor', $first, $last, $email, $this->hashDoc,
                    '19' . mt_rand(65, 92) . '-' . str_pad((string)mt_rand(1, 12), 2, '0', STR_PAD_LEFT) . '-' . str_pad((string)mt_rand(1, 28), 2, '0', STR_PAD_LEFT),
                    $female ? 'female' : 'male', '+970 599 1' . str_pad((string)$i, 4, '0', STR_PAD_LEFT), $cities[$i % count($cities)], now_str()]);
                $id = (int)$this->db->lastInsertId();
                $bio = self::TITLES[$dept] . ' ' . ucfirst($years[$i % count($years)]) . ' years of clinical experience.';
                $prof->execute([$id, $depRows ? array_search($dept, $depRows) : null, 'Dr.', $bio, null]);
                $i++;
            }
        });
    }

    private function stagePatients(): void
    {
        $this->stage('patients', function () {
            $used = array_flip($this->db->query("SELECT email FROM users")->fetchAll(PDO::FETCH_COLUMN));
            $cities = ['Nablus', 'Ramallah', 'Jenin', 'Tulkarm', 'Hebron', 'Gaza', 'Qalqilya', 'Salfit', 'Tubas', 'Jericho', 'Bethlehem'];
            $streets = ['Rafidia St', 'Main St', 'Old City', 'University St', 'Hospital St', 'Market Rd', 'Olive St'];
            $i = (int)$this->db->query("SELECT COUNT(*) FROM users WHERE role='patient'")->fetchColumn();
            $n = 0;
            while ((int)$this->db->query("SELECT COUNT(*) FROM users WHERE role='patient'")->fetchColumn() < 800) {
                $female = mt_rand(0, 1) === 1;
                $first = $female ? self::FEMALE[array_rand(self::FEMALE)] : self::MALE[array_rand(self::MALE)];
                $last = self::FAMILY[array_rand(self::FAMILY)];
                $email = strtolower($first . '.' . $last) . '@example.com';
                $email = preg_replace('/[^a-z.@]/', '', str_replace(' ', '', $email));
                if (isset($used[$email])) { $email = str_replace('@', '.' . $n . '@', $email); }
                $n++;
                if (isset($used[$email])) continue;
                $used[$email] = 1;
                $this->insUser->execute(['patient', $first, $last, $email, $this->hashPat,
                    '19' . mt_rand(50, 99) . '-' . str_pad((string)mt_rand(1, 12), 2, '0', STR_PAD_LEFT) . '-' . str_pad((string)mt_rand(1, 28), 2, '0', STR_PAD_LEFT),
                    $female ? 'female' : 'male', '+970 59' . mt_rand(7000000, 9999999),
                    $cities[array_rand($cities)] . ', ' . $streets[array_rand($streets)], now_str()]);
                $i++;
            }
        });
    }

    private function loadIds(): void
    {
        $this->docIds = array_map('intval', $this->db->query("SELECT id FROM users WHERE role='doctor' ORDER BY id")->fetchAll(PDO::FETCH_COLUMN));
        $this->patIds = array_map('intval', $this->db->query("SELECT id FROM users WHERE role='patient' ORDER BY id")->fetchAll(PDO::FETCH_COLUMN));
    }

    private function stageAvailability(): void
    {
        $this->stage('avail', function () {
            $win = [['09:00', '12:00'], ['16:00', '18:00']];
            for ($day = 0; $day < 28; $day++) {
                $date = date('Y-m-d', strtotime("+$day day"));
                if (date('w', strtotime($date)) === '5') continue; // Friday closed
                foreach ($this->docIds as $i => $did) {
                    $w = $win[($day + $i) % 2];
                    make_slots($this->db, $did, $date, $w[0], $w[1], 30);
                }
            }
        });
    }

    private function stagePastAppointments(): void
    {
        $this->stage('past', function () {
            $times = [['08:30','09:00'],['09:00','09:30'],['09:30','10:00'],['10:00','10:30'],['10:30','11:00'],['11:00','11:30'],['11:30','12:00'],['16:00','16:30'],['16:30','17:00'],['17:00','17:30'],['17:30','18:00']];
            // 12 weeks back (~72 working days), ~44 appointments a day
            for ($d = 84; $d >= 1; $d--) {
                $date = date('Y-m-d', strtotime("-$d day"));
                if (date('w', strtotime($date)) === '5') continue;
                $used = [];
                $count = mt_rand(38, 50);
                for ($k = 0; $k < $count; $k++) {
                    $doc = $this->docIds[mt_rand(0, count($this->docIds) - 1)];
                    $tm = $times[mt_rand(0, count($times) - 1)];
                    $key = $doc . '|' . $tm[0];
                    if (isset($used[$key])) continue;
                    $used[$key] = 1;
                    $pat = $this->patIds[mt_rand(0, count($this->patIds) - 1)];
                    $r = mt_rand(1, 100);
                    $status = $r <= 82 ? 'completed' : ($r <= 92 ? 'cancelled' : 'completed');
                    $ref = 'OCM-' . strtoupper(bin2hex(random_bytes(3)));
                    $this->insAppt->execute([$ref, $pat, $doc, null, $date, $tm[0], $tm[1],
                        self::REASONS[mt_rand(0, count(self::REASONS) - 1)], $status, $date . ' 07:' . str_pad((string)mt_rand(10, 59), 2, '0', STR_PAD_LEFT) . ':00']);
                }
            }
        });
    }

    private function stageFutureAppointments(): void
    {
        $this->stage('future', function () {
            $today = date('Y-m-d');
            $sq = $this->db->prepare("SELECT a.id, a.doctor_id, a.date, a.start_time, a.end_time FROM availabilities a
                WHERE a.date >= ? AND a.id NOT IN (SELECT COALESCE(availability_id,0) FROM appointments WHERE availability_id IS NOT NULL)
                ORDER BY a.date, a.start_time");
            $sq->execute([$today]);
            $slots = $sq->fetchAll();
            shuffle($slots);
            $target = min(800, (int)(count($slots) * 0.35));
            for ($i = 0; $i < $target && $i < count($slots); $i++) {
                $s = $slots[$i];
                $pat = $this->patIds[mt_rand(0, count($this->patIds) - 1)];
                $ref = 'OCM-' . strtoupper(bin2hex(random_bytes(3)));
                try {
                    $this->insAppt->execute([$ref, $pat, (int)$s['doctor_id'], (int)$s['id'], $s['date'], $s['start_time'], $s['end_time'],
                        self::REASONS[mt_rand(0, count(self::REASONS) - 1)], 'booked', now_str()]);
                } catch (\PDOException $e) { /* slot raced: skip */ }
            }
        });
    }

    private function stageRecords(): void
    {
        $this->stage('records', function () {
            $done = $this->db->query("SELECT a.id, a.patient_id AS p, a.doctor_id AS d, a.date FROM appointments a
                WHERE a.status='completed' AND a.id NOT IN (SELECT appointment_id FROM visits)")->fetchAll();
            $vi = $this->db->prepare("INSERT INTO visits (appointment_id, patient_id, doctor_id, diagnosis, notes, created_at) VALUES (?,?,?,?,?,?)");
            $pi = $this->db->prepare("INSERT INTO prescriptions (visit_id, medication, dosage, instructions) VALUES (?,?,?,?)");
            foreach ($done as $i => $o) {
                $x = self::DX[$i % count(self::DX)];
                $vi->execute([(int)$o['id'], (int)$o['p'], (int)$o['d'], $x[0], $x[1], $o['date'] . ' 12:00:00']);
                $vid = (int)$this->db->lastInsertId();
                foreach ($x[2] as $rx) $pi->execute([$vid, $rx[0], $rx[1], $rx[2]]);
            }
        });
    }

    private function stageReviews(): void
    {
        $this->stage('reviews', function () {
            $done = $this->db->query("SELECT a.id, a.patient_id AS p, a.doctor_id AS d FROM appointments a
                WHERE a.status='completed' AND a.id NOT IN (SELECT appointment_id FROM reviews)")->fetchAll();
            $rv = $this->db->prepare("INSERT INTO reviews (appointment_id, patient_id, doctor_id, rating, comment, created_at) VALUES (?,?,?,?,?,?)");
            foreach ($done as $i => $o) {
                if ($i % 3 === 2) continue; // about two thirds leave a review
                $c = self::REVIEW_COMMENTS[$i % count(self::REVIEW_COMMENTS)];
                $rv->execute([(int)$o['id'], (int)$o['p'], (int)$o['d'], $c[0], $c[1], now_str()]);
            }
        });
    }

    private function stageReports(): void
    {
        $this->stage('reports', function () {
            $done = $this->db->query("SELECT a.id, a.patient_id AS p, a.doctor_id AS d, a.date FROM appointments a
                WHERE a.status='completed' ORDER BY a.id DESC LIMIT 900")->fetchAll();
            $ri = $this->db->prepare("INSERT INTO patient_reports (patient_id, doctor_id, appointment_id, title, body, created_at) VALUES (?,?,?,?,?,?)");
            $bodies = [
                'Results are within the normal range. No action needed; keep the yearly check-up schedule.',
                'Mild abnormality noted and discussed during the visit. Follow the treatment plan and repeat the test in 6 weeks.',
                'Findings match the clinical picture. Medication adjusted accordingly; contact the clinic if symptoms change.',
                'All values stable compared with the previous report. Continue current medication.',
            ];
            $n = 0;
            foreach ($done as $i => $o) {
                if ($n >= 150) break;
                if ($i % 6 !== 0) continue;
                $ri->execute([(int)$o['p'], (int)$o['d'], (int)$o['id'],
                    self::REPORT_TITLES[$i % count(self::REPORT_TITLES)], $bodies[$i % count($bodies)], $o['date'] . ' 18:00:00']);
                $n++;
            }
        });
    }

    private function stageEnquiries(): void
    {
        $this->stage('enquiries', function () {
            $subjects = [
                ['Working hours', 'Are you open on Fridays or only by appointment?'],
                ['Insurance', 'Which insurance providers do you accept?'],
                ['Lab results', 'When will my blood test results be ready?'],
                ['Home visits', 'Do you offer home visits for elderly patients?'],
                ['Vaccinations', 'Can I book flu shots for the whole family in one visit?'],
                ['Referral letter', 'I need a referral letter for a specialist hospital. What is the process?'],
                ['Medical report', 'My employer asked for a medical report. Can the clinic issue one?'],
                ['Parking', 'Is there parking near the clinic?'],
                ['Payment', 'Do you accept card payments or cash only?'],
                ['New patient', 'What documents should I bring to my first appointment?'],
            ];
            $replies = [
                'Thank you for contacting OCM Clinic. Fridays are closed; urgent cases are seen by appointment.',
                'We accept most major insurance cards. Please bring yours to the first visit to confirm coverage.',
                'Results are usually ready within 48 hours. You will be contacted as soon as they arrive.',
                'Yes, home visits can be arranged for patients who cannot travel. Call us to schedule.',
            ];
            $eq = $this->db->prepare("INSERT INTO enquiries (user_id, name, email, subject, message, reply, replied_at, status, created_at) VALUES (?,?,?,?,?,?,?,?,?)");
            $pats = $this->db->query("SELECT id, first_name, last_name, email FROM users WHERE role='patient' ORDER BY id LIMIT 300")->fetchAll();
            for ($i = 0; $i < 40; $i++) {
                $s = $subjects[$i % count($subjects)];
                $withUser = $i % 4 !== 3 && !empty($pats);
                $p = $withUser ? $pats[$i % count($pats)] : null;
                $replied = $i % 3 !== 0;
                $eq->execute([
                    $p ? (int)$p['id'] : null,
                    $p ? $p['first_name'] . ' ' . $p['last_name'] : (self::MALE[$i % count(self::MALE)] . ' ' . self::FAMILY[$i % count(self::FAMILY)]),
                    $p ? $p['email'] : 'visitor' . $i . '@example.com',
                    $s[0], $s[1],
                    $replied ? $replies[$i % count($replies)] : null,
                    $replied ? now_str() : null,
                    $replied ? 'replied' : 'open',
                    date('Y-m-d H:i:s', strtotime('-' . mt_rand(1, 60) . ' days')),
                ]);
            }
        });
    }

    private function stageMessages(): void
    {
        $this->stage('messages', function () {
            $admin = (int)$this->db->query("SELECT id FROM users WHERE role='admin' ORDER BY id LIMIT 1")->fetchColumn();
            $mi = $this->db->prepare("INSERT INTO messages (sender_id, recipient_id, body, is_read, created_at) VALUES (?,?,?,?,?)");
            $patientLines = [
                'Doctor, should I keep taking the medication after the symptoms stop?',
                'Thank you for the visit yesterday. When should I come back?',
                'I need to move my appointment to next week if possible.',
                'The prescription is finished, do I need a new one?',
                'Is it normal to feel dizzy after the new tablets?',
            ];
            $doctorLines = [
                'Finish the full course even if you feel better.',
                'Come back in two weeks, and bring your test results.',
                'No problem, choose any free slot from the booking page.',
                'Yes, book a short follow-up and I will renew it.',
                'It can happen in the first days. If it continues, book a visit this week.',
            ];
            $done = $this->db->query("SELECT a.patient_id AS p, a.doctor_id AS d, a.date FROM appointments a WHERE a.status='completed' ORDER BY a.id DESC LIMIT 160")->fetchAll();
            $n = 0;
            foreach ($done as $i => $o) {
                if ($n >= 480) break;
                $q = $patientLines[$i % count($patientLines)];
                $a = $doctorLines[$i % count($doctorLines)];
                $t = strtotime($o['date'] . ' 19:00:00');
                $mi->execute([(int)$o['p'], (int)$o['d'], $q, 1, date('Y-m-d H:i:s', $t)]);
                $mi->execute([(int)$o['d'], (int)$o['p'], $a, $i % 5 !== 0 ? 1 : 0, date('Y-m-d H:i:s', $t + 3600)]);
                $n += 2;
                if ($i % 8 === 0 && $admin) { // occasional patient -> admin message
                    $mi->execute([(int)$o['p'], $admin, 'Hello, I have a question about my invoice from last visit.', 1, date('Y-m-d H:i:s', $t + 7200)]);
                    $n++;
                }
            }
        });
    }

    private function stageNotifications(): void
    {
        $this->stage('notifications', function () {
            $nf = $this->db->prepare("INSERT INTO notifications (user_id, message, link, is_read, ukey, created_at) VALUES (?,?,?,0,?,?)");
            // Skip users already welcomed: a failed execute poisons the sqlite prepared statement.
            foreach ($this->db->query("SELECT id, role FROM users WHERE id NOT IN (SELECT user_id FROM notifications WHERE ukey='welcome')")->fetchAll() as $u) {
                $link = $u['role'] === 'doctor' ? '/doctor' : ($u['role'] === 'admin' ? '/admin' : '/dashboard');
                $msg = $u['role'] === 'patient'
                    ? 'Welcome to OCM Clinic. You will get notifications here about bookings, replies and reminders.'
                    : ($u['role'] === 'doctor' ? 'Tip: use the weekly calendar to see your whole week at a glance.' : 'Welcome to the OCM admin panel.');
                $nf->execute([(int)$u['id'], $msg, $link, 'welcome', now_str()]);
            }
        });
    }
}
