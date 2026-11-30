<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use PDO;

// Base demo data: exact port of v1 seed_db() + seed_v2(). Guarded by meta markers, safe to re-run.
class OcmBaseSeeder extends Seeder
{
    // Demo passwords come from the environment (OCM_SEED_*); the fallback is for local dev only.
    public static function adminPw(): string { return self::pw('OCM_SEED_ADMIN_PW'); }
    public static function doctorPw(): string { return self::pw('OCM_SEED_DOCTOR_PW'); }
    public static function patientPw(): string { return self::pw('OCM_SEED_PATIENT_PW'); }

    private static function pw(string $key): string
    {
        $v = getenv($key);
        return ($v !== false && $v !== '') ? $v : 'demo1234';
    }

    public function run(): void
    {
        $db = pdo();
        $this->seedBase($db);
        $this->seedV2($db);
    }

    private function seedBase(PDO $db): void
    {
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
        create_user($db, 'admin', 'Clinic', 'Administrator', 'admin@ocm.clinic', self::adminPw(), ['phone' => '+970 599 000 001', 'address' => 'Gaza']);
    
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
            $id = create_user($db, 'doctor', $d[0], $d[1], $d[2], self::doctorPw(), [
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
            ['Omar', 'Khalil', 'omar.khalil@ocm.clinic', self::patientPw()],
            ['Huda', 'Salem', 'huda.salem@example.com', self::patientPw()],
            ['Yousef', 'Awad', 'yousef.awad@example.com', self::patientPw()],
            ['Mariam', 'Qasem', 'mariam.qasem@example.com', self::patientPw()],
            ['Bilal', 'Farah', 'bilal.farah@example.com', self::patientPw()],
            ['Nour', 'Hajjaj', 'nour.hajjaj@example.com', self::patientPw()],
            ['Salma', 'Zorob', 'salma.zorob@example.com', self::patientPw()],
            ['Anas', 'Moghayer', 'anas.moghayer@example.com', self::patientPw()],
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

    private function seedV2(PDO $db): void
    {
        $mark = $db->query("SELECT v FROM meta WHERE k='seed2'")->fetchColumn();
        if ($mark) return;
        // Fresh database: base seeder has run before us, so the users exist.
        $docs = $db->query("SELECT u.id FROM users u WHERE u.role='doctor' ORDER BY u.id")->fetchAll(PDO::FETCH_COLUMN);
        $pats = $db->query("SELECT id FROM users WHERE role='patient' ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
        if (!$docs || !$pats) return;
        $db->beginTransaction();
        mt_srand(2027);
        $old = $db->query("SELECT id, patient_id AS p, doctor_id AS d FROM appointments WHERE status='completed'")->fetchAll();
    
        $ins = $db->prepare("INSERT INTO appointments (ref, patient_id, doctor_id, availability_id, date, start_time, end_time, reason, status, created_at)
            VALUES (?,?,?,?,?,?,?,?,?,?)");
        $reasons = ['Follow-up visit', 'New symptoms', 'Routine check-up', 'Lab results review', 'Consultation', 'Vaccination advice', 'Persistent headache', 'Back pain'];
        $times = [['09:00','09:30'],['09:30','10:00'],['10:00','10:30'],['10:30','11:00'],['16:00','16:30'],['16:30','17:00'],['17:00','17:30']];
        $newDone = [];
        // History: the last 21 days, 2-4 visits a day (closed Fridays)
        for ($d = 21; $d >= 1; $d--) {
            $date = date('Y-m-d', strtotime("-$d day"));
            if (date('w', strtotime($date)) === '5') continue;
            $n = mt_rand(2, 4);
            $used = [];
            for ($k = 0; $k < $n; $k++) {
                $doc = $docs[mt_rand(0, count($docs) - 1)];
                $tm = $times[mt_rand(0, count($times) - 1)];
                $key = $doc . $tm[0];
                if (isset($used[$key])) continue;
                $used[$key] = 1;
                $pat = $pats[mt_rand(0, count($pats) - 1)];
                $r = mt_rand(1, 100);
                $status = $r <= 78 ? 'completed' : 'cancelled';
                $ref = 'OCM-' . strtoupper(bin2hex(random_bytes(3)));
                $ins->execute([$ref, $pat, $doc, null, $date, $tm[0], $tm[1], $reasons[mt_rand(0, count($reasons) - 1)], $status, $date . ' 07:30:00']);
                if ($status === 'completed') $newDone[] = ['id' => (int)$db->lastInsertId(), 'p' => (int)$pat, 'd' => (int)$doc];
            }
        }
        // Existing completed visits from the base seed get records too
        $done = [];
        foreach ($old as $o) $done[] = ['id' => (int)$o['id'], 'p' => (int)$o['p'], 'd' => (int)$o['d']];
        foreach ($newDone as $o) $done[] = $o;
    
        $dx = [
            ['Mild seasonal allergy', 'Symptoms are mild. Advised to avoid dust and keep windows closed in the morning. Review in two weeks if no improvement.', [['Cetirizine', '10 mg once daily', 'Take in the evening for 10 days']]],
            ['Viral upper respiratory infection', 'Rest, fluids and steam inhalation. No antibiotics needed at this stage.', [['Paracetamol', '500 mg every 8 hours', 'Only if fever or pain'], ['Saline nasal spray', '2 sprays each side', 'Three times daily for 5 days']]],
            ['Vitamin D deficiency', 'Blood test shows low vitamin D. Advised short daily sun exposure and supplements. Repeat test in 3 months.', [['Vitamin D3', '2000 IU once daily', 'Take with a meal for 12 weeks']]],
            ['Tension headache', 'Related to stress and long screen time. Advised regular breaks, water and sleep routine.', [['Ibuprofen', '400 mg when needed', 'Maximum 3 times a day, with food']]],
            ['Mild hypertension', 'Blood pressure 145/92 at the clinic. Reduce salt, walk daily, check pressure at home and bring the log next visit.', [['Amlodipine', '5 mg once daily', 'Morning, long-term until review']]],
            ['Routine check-up: healthy', 'All measurements are in the normal range. No treatment needed. Annual check-up recommended.', []],
            ['Lower back strain', 'Muscle strain after lifting. Gentle stretching and heat. Avoid heavy lifting for two weeks.', [['Diclofenac gel', 'Apply thin layer', 'Twice daily for 7 days']]],
        ];
        $vi = $db->prepare("INSERT INTO visits (appointment_id, patient_id, doctor_id, diagnosis, notes, created_at) VALUES (?,?,?,?,?,?)");
        $pi = $db->prepare("INSERT INTO prescriptions (visit_id, medication, dosage, instructions) VALUES (?,?,?,?)");
        foreach ($done as $i => $o) {
            $x = $dx[$i % count($dx)];
            $vi->execute([$o['id'], $o['p'], $o['d'], $x[0], $x[1], now_str()]);
            $vid = (int)$db->lastInsertId();
            foreach ($x[2] as $rx) $pi->execute([$vid, $rx[0], $rx[1], $rx[2]]);
        }
    
        // Reviews on about two thirds of the completed visits (the first one is left for the demo patient to review)
        $comments = [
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
        ];
        $rv = $db->prepare("INSERT INTO reviews (appointment_id, patient_id, doctor_id, rating, comment, created_at) VALUES (?,?,?,?,?,?)");
        foreach ($done as $i => $o) {
            if ($i === 0) continue;
            if ($i % 3 === 2) continue;
            $c = $comments[$i % count($comments)];
            $rv->execute([$o['id'], $o['p'], $o['d'], $c[0], $c[1], now_str()]);
        }
    
        // Starter notifications
        $admin = (int)$db->query("SELECT id FROM users WHERE role='admin' ORDER BY id LIMIT 1")->fetchColumn();
        $nf = $db->prepare("INSERT INTO notifications (user_id, message, link, is_read, ukey, created_at) VALUES (?,?,?,?,?,?)");
        $nf->execute([$admin, 'Welcome to the OCM admin panel. Charts of clinic activity are on your dashboard.', '/admin', 0, 'welcome', now_str()]);
        foreach ($docs as $did) $nf->execute([(int)$did, 'Tip: use the weekly calendar to see your whole week at a glance.', '/doctor/calendar', 0, 'welcome', now_str()]);
        foreach ($pats as $pid) $nf->execute([(int)$pid, 'Welcome to OCM Clinic. You will get notifications here about bookings, replies and reminders.', '/dashboard', 0, 'welcome', now_str()]);
    
        $db->prepare("INSERT INTO meta (k, v) VALUES ('seed2', ?)")->execute([now_str()]);
        $db->commit();
    }
}
