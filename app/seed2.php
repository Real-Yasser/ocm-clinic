<?php
// Extra fictional demo data for v2 features (history, records, reviews, notifications).
// Runs once (guarded by meta key) and never touches existing rows.

function seed_v2(PDO $db): void {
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
