<?php
// OCM Assistant — a rule-based, bilingual (EN/AR) patient chatbot.
// No external services: answers are built from the clinic's own database
// (departments, doctors, free slots) plus fixed clinic information.
// Safety: it never diagnoses; it points patients to the right department
// and to booking, and sends red-flag symptoms to emergency care.

function cb_t(string $en, string $ar): string { return lang() === 'ar' ? $ar : $en; }

// Arabic department display names (departments are stored in English).
function cb_dep_ar(): array {
    return [
        'General Medicine' => 'الطب العام',
        'Cardiology' => 'القلب',
        'Pediatrics' => 'الأطفال',
        'Dermatology' => 'الجلدية',
        'Dentistry' => 'الأسنان',
        'Orthopedics' => 'العظام',
        'Ophthalmology' => 'العيون',
        'Neurology' => 'الأعصاب والمخ',
    ];
}
function cb_dep_name(string $en): string {
    if (lang() !== 'ar') return $en;
    return cb_dep_ar()[$en] ?? $en;
}

// Normalize Arabic for matching: unify alef forms, strip tatweel.
function cb_norm(string $s): string {
    $s = mb_strtolower(trim($s));
    $s = str_replace(['أ', 'إ', 'آ', 'ٱ'], 'ا', $s);
    $s = str_replace('ـ', '', $s);
    return $s;
}
function cb_has(string $haystack, array $needles): bool {
    foreach ($needles as $n) {
        if ($n !== '' && mb_strpos($haystack, $n) !== false) return true;
    }
    return false;
}

// Keywords for each department (English + Arabic, after cb_norm).
function cb_dep_keywords(): array {
    return [
        'Cardiology' => ['cardio', 'heart', 'chest', 'palpitation', 'blood pressure', 'قلب', 'صدر', 'ضغط', 'خفقان'],
        'Dentistry' => ['dent', 'tooth', 'teeth', 'gum', 'molar', 'سن', 'اسنان', 'ضرس', 'لثة'],
        'Dermatology' => ['derm', 'skin', 'rash', 'acne', 'hair', 'mole', 'eczema', 'جلد', 'بشرة', 'طفح', 'حبوب', 'شعر', 'اكزيما'],
        'Ophthalmology' => ['eye', 'vision', 'blurry', 'sight', 'عين', 'عيون', 'نظر', 'رؤية', 'ابصار'],
        'Neurology' => ['neuro', 'headache', 'migraine', 'numb', 'dizz', 'seizure', 'nerve', 'اعصاب', 'صداع', 'دوخة', 'تنميل', 'مخ'],
        'Orthopedics' => ['ortho', 'bone', 'joint', 'knee', 'fracture', 'sprain', 'back pain', 'shoulder', 'عظم', 'عظام', 'مفصل', 'ركبة', 'كسر', 'ظهر', 'كتف'],
        'Pediatrics' => ['pediatr', 'child', 'baby', 'infant', 'kid', 'son', 'daughter', 'طفل', 'اطفال', 'رضيع', 'ابني', 'ابنتي', 'بنتي', 'ولدي'],
        'General Medicine' => ['general', 'fever', 'cold', 'flu', 'cough', 'tired', 'fatigue', 'stomach', 'checkup', 'check-up', 'sore throat', 'عام', 'حرارة', 'حمى', 'زكام', 'كحة', 'سعال', 'تعب', 'معدة', 'فحص', 'حلق'],
    ];
}

// Red-flag symptoms that need emergency care, not an appointment.
function cb_red_flags(): array {
    return [
        ["can't breathe", 'cannot breathe', 'trouble breathing', 'difficulty breathing', 'shortness of breath', 'ما بقدر اتنفس', 'صعوبة تنفس', 'ضيق تنفس', 'ما فيني اتنفس'],
        ['severe chest pain', 'crushing chest', 'الم شديد بالصدر'],
        ['severe bleeding', 'heavy bleeding', 'نزيف شديد', 'نزيف قوي', 'نزف'],
        ['unconscious', 'passed out', 'فاقد الوعي', 'اغماء', 'فقد الوعي'],
        ['stroke', 'جلطة', 'سكتة'],
        ['severe allergic', 'anaphylax', 'حساسية شديدة'],
        ['suicid', 'kill myself', 'انتحار', 'انهي حياتي'],
    ];
}

// Localized slot label (slot_label() is English-only; pages fix it via ar_translate, JSON does not).
function cb_slot_label(array $s): string {
    if (lang() !== 'ar') return slot_label($s);
    $today = date('Y-m-d');
    if ($s['date'] === $today) return 'اليوم ' . $s['start_time'];
    if ($s['date'] === date('Y-m-d', strtotime('+1 day'))) return 'غداً ' . $s['start_time'];
    return date('j/n', strtotime($s['date'])) . ' ' . $s['start_time'];
}

function cb_doctor_card(array $d): array {
    return [
        'name' => person_name($d['first_name'], $d['last_name'], true),
        'dept' => cb_dep_name($d['department'] ?? ''),
        'rating' => $d['rating_count'] > 0 ? number_format($d['avg_rating'], 1) . ' (' . $d['rating_count'] . ')' : cb_t('No reviews yet', 'لا تقييمات بعد'),
        'next' => $d['next_slot'] ? cb_t('Next: ', 'أقرب موعد: ') . cb_slot_label($d['next_slot']) : cb_t('No free times', 'لا أوقات متاحة'),
        'profile' => url('/doctors/' . (int)$d['id']),
        'book' => url('/book?doctor=' . (int)$d['id']),
        'book_label' => cb_t('Book', 'احجز'),
    ];
}

function cb_find_doctors(?string $depName = null, int $limit = 4): array {
    $sql = "SELECT u.*, dp.title, dp.bio, dp.photo, d.name AS department FROM users u
        JOIN doctor_profiles dp ON dp.user_id = u.id
        LEFT JOIN departments d ON d.id = dp.department_id
        WHERE u.role='doctor'";
    $args = [];
    if ($depName !== null) { $sql .= " AND d.name = ?"; $args[] = $depName; }
    $sql .= " ORDER BY u.first_name, u.last_name";
    $st = pdo()->prepare($sql);
    $st->execute($args);
    $docs = enrich_doctors($st->fetchAll());
    // Soonest available first.
    usort($docs, fn($a, $b) => [$a['next_slot'] ? $a['next_slot']['date'] . $a['next_slot']['start_time'] : '9999'] <=> [$b['next_slot'] ? $b['next_slot']['date'] . $b['next_slot']['start_time'] : '9999']);
    return array_slice($docs, 0, $limit);
}

function cb_reply(string $html, array $suggestions = [], array $cards = []): void {
    json_out(['reply' => $html, 'suggestions' => $suggestions, 'cards' => $cards]);
}

function cb_chips_default(): array {
    return [
        cb_t('Find a doctor', 'أبحث عن طبيب'),
        cb_t('Book an appointment', 'أريد حجز موعد'),
        cb_t('Departments', 'الأقسام'),
        cb_t('Opening hours', 'ساعات الدوام'),
    ];
}

// JSON endpoint: POST /api/chat  {message, csrf}
function api_chat(): void {
    if (!is_post()) json_out(['error' => 'POST only'], 405);
    $body = json_decode((string)file_get_contents('php://input'), true);
    $msg = trim((string)($body['message'] ?? ''));
    if (!hash_equals((string)session()->token(), (string)($body['_token'] ?? $body['csrf'] ?? ''))) {
        json_out(['error' => 'session'], 419);
    }
    // Light per-session rate limit: 40 messages / 5 minutes.
    $now = time();
    $rl = session('chat_rl') ?? ['start' => $now, 'n' => 0];
    if ($now - $rl['start'] > 300) $rl = ['start' => $now, 'n' => 0];
    $rl['n']++;
    session(['chat_rl' => $rl]);
    if ($rl['n'] > 40) {
        cb_reply(cb_t('You are sending messages quickly. Please wait a few minutes and try again.',
            'ترسل الرسائل بسرعة. انتظر بضع دقائق ثم حاول مرة أخرى.'));
    }
    if ($msg === '' || mb_strlen($msg) > 500) {
        cb_reply(cb_t('Please write a short question (up to 500 characters).', 'اكتب سؤالاً قصيراً (حتى 500 حرف).'));
    }

    $q = cb_norm($msg);

    // ---- Emergency red flags first ----
    foreach (cb_red_flags() as $flags) {
        if (cb_has($q, $flags)) {
            cb_reply(
                '<p>' . h(cb_t('This sounds like it could be an emergency. Please call an ambulance or go to the nearest emergency room now — do not wait for an online appointment.',
                    'يبدو أن هذا قد يكون طارئاً. اتصل بالإسعاف أو اذهب لأقرب قسم طوارئ الآن — لا تنتظر موعداً عبر الإنترنت.')) . '</p>' .
                '<p class="muted">' . h(cb_t('I am an automated assistant and cannot assess medical emergencies.', 'أنا مساعد آلي ولا أستطيع تقييم الحالات الطارئة.')) . '</p>',
                [cb_t('Find a doctor', 'أبحث عن طبيب'), cb_t('Contact the clinic', 'تواصل مع العيادة')]
            );
        }
    }

    // ---- Greeting ----
    if (cb_has($q, ['hello', 'hi ', 'hey', 'salam', 'مرحبا', 'اهلا', 'هلا', 'السلام', 'صباح', 'مساء']) || in_array($q, ['hi', 'hii', 'yo'], true)) {
        cb_reply(
            '<p>' . h(cb_t('Hello! I am the OCM Clinic assistant. I can help you find a doctor, see the earliest free appointments, and guide you through booking.',
                'أهلاً! أنا مساعد عيادة OCM. أقدر أساعدك تلاقي طبيب، وتشوف أقرب المواعيد المتاحة، وأرشدك خطوة بخطوة للحجز.')) . '</p>' .
            '<p>' . h(cb_t('Note: I cannot give medical advice or diagnoses — for that, please book a visit with a doctor.',
                'ملاحظة: لا أستطيع تقديم نصائح طبية أو تشخيص — لهذا احجز زيارة مع طبيب.')) . '</p>',
            cb_chips_default()
        );
    }

    // ---- Thanks / bye ----
    if (cb_has($q, ['thank', 'shukran', 'thx', 'شكرا', 'يعطيك العافية', 'تسلم'])) {
        cb_reply('<p>' . h(cb_t('You are welcome! Anything else I can help with?', 'العفو! في شي تاني بقدر أساعدك فيه؟')) . '</p>', cb_chips_default());
    }
    if (cb_has($q, ['bye', 'goodbye', 'see you', 'باي', 'مع السلامة'])) {
        cb_reply('<p>' . h(cb_t('Take care! We are here whenever you need us.', 'اعتنِ بنفسك! نحن هنا متى احتجتنا.')) . '</p>', []);
    }

    // ---- Doctor by name ----
    $db = pdo();
    $docsAll = $db->query("SELECT u.id, u.first_name, u.last_name FROM users u WHERE u.role='doctor'")->fetchAll();
    $nameHit = null;
    foreach ($docsAll as $d) {
        $f = cb_norm($d['first_name']);
        $l = cb_norm($d['last_name']);
        $fa = cb_norm(ar_text_plain($d['first_name']));
        $la = cb_norm(ar_text_plain($d['last_name']));
        if ((mb_strlen($f) >= 3 && mb_strpos($q, $f) !== false) || (mb_strlen($l) >= 3 && mb_strpos($q, $l) !== false)
            || (mb_strlen($fa) >= 3 && $fa !== $f && mb_strpos($q, $fa) !== false) || (mb_strlen($la) >= 3 && $la !== $l && mb_strpos($q, $la) !== false)) { $nameHit = (int)$d['id']; break; }
    }
    if ($nameHit) {
        $st = $db->prepare("SELECT u.*, dp.title, dp.bio, dp.photo, d.name AS department FROM users u
            JOIN doctor_profiles dp ON dp.user_id = u.id LEFT JOIN departments d ON d.id = dp.department_id
            WHERE u.id = ? AND u.role='doctor'");
        $st->execute([$nameHit]);
        $doc = enrich_doctors([$st->fetch()])[0];
        cb_reply(
            '<p>' . h(cb_t('Here is what I found:', 'هذا ما وجدته:')) . '</p>',
            [cb_t('Earliest appointments', 'أقرب المواعيد'), cb_t('Departments', 'الأقسام')],
            [cb_doctor_card($doc)]
        );
    }

    // ---- Department match (exact names, then symptom keywords) ----
    $deps = $db->query("SELECT * FROM departments ORDER BY name")->fetchAll();
    $depHit = null;
    foreach ($deps as $dep) {
        $en = cb_norm($dep['name']);
        if (mb_strpos($q, $en) !== false) { $depHit = $dep['name']; break; }
        $ar = cb_dep_ar()[$dep['name']] ?? null;
        if ($ar && mb_strpos($q, cb_norm($ar)) !== false) { $depHit = $dep['name']; break; }
    }
    $symptomHit = null;
    if (!$depHit) {
        foreach (cb_dep_keywords() as $depName => $kws) {
            if (cb_has($q, $kws)) { $symptomHit = $depName; break; }
        }
    }

    if ($depHit || $symptomHit) {
        $which = $depHit ?: $symptomHit;
        $cards = array_map('cb_doctor_card', cb_find_doctors($which));
        if ($symptomHit && !$depHit) {
            $lead = '<p>' . h(cb_t('I cannot diagnose conditions, but for what you describe the right starting point is usually: ',
                'لا أستطيع تشخيص الحالات، لكن لما وصفت نقطة البداية المناسبة عادة هي: ')) . '<strong>' . h(cb_dep_name($which)) . '</strong>.</p>';
        } else {
            $lead = '<p><strong>' . h(cb_dep_name($which)) . '</strong> — ' . h(cb_t('here are our doctors:', 'هؤلاء أطباؤنا:')) . '</p>';
        }
        cb_reply(
            $lead . '<p class="muted">' . h(cb_t('The doctor will examine you and decide on the right care.', 'الطبيب سيفحصك ويقرر العلاج المناسب.')) . '</p>',
            [cb_t('Earliest appointments', 'أقرب المواعيد'), cb_t('How do I book?', 'كيف أحجز؟'), cb_t('Departments', 'الأقسام')],
            $cards
        );
    }

    // ---- List departments ----
    if (cb_has($q, ['department', 'specialt', 'اقسام', 'تخصص', 'قسم'])) {
        $list = '<p>' . h(cb_t('Our departments:', 'أقسامنا:')) . '</p><ul>';
        foreach ($deps as $dep) $list .= '<li><strong>' . h(cb_dep_name($dep['name'])) . '</strong></li>';
        $list .= '</ul>';
        cb_reply($list, [cb_t('Earliest appointments', 'أقرب المواعيد'), cb_t('Find a doctor', 'أبحث عن طبيب')]);
    }

    // ---- Earliest availability ----
    if (cb_has($q, ['earliest', 'soonest', 'next available', 'availability', 'available', 'when can', 'free slot', 'اقرب موعد', 'متى', 'اوقات متاحة', 'مواعيد متاحة', 'فاضي'])) {
        $docs = cb_find_doctors(null, 3);
        cb_reply(
            '<p>' . h(cb_t('The soonest free appointments right now:', 'أقرب المواعيد المتاحة حالياً:')) . '</p>',
            [cb_t('How do I book?', 'كيف أحجز؟'), cb_t('Departments', 'الأقسام')],
            array_map('cb_doctor_card', $docs)
        );
    }

    // ---- My appointments (patient-facing, uses the session) ----
    if (cb_has($q, ['my appointment', 'my booking', 'my visit', 'مواعيدي', 'حجوزاتي', 'حجزي'])) {
        $u = current_user();
        if (!$u) {
            cb_reply('<p>' . h(cb_t('Log in first and I can show your upcoming appointments. You can also find them any time under "My Appointments".',
                'سجل دخولك أولاً وأعرض لك مواعيدك القادمة. وتقدر تشوفها دائماً من صفحة "مواعيدي".')) . '</p>',
                [cb_t('Log in', 'تسجيل الدخول'), cb_t('Sign up', 'إنشاء حساب')]);
        }
        if ($u['role'] !== 'patient') {
            cb_reply('<p>' . h(cb_t('You are signed in as staff — appointments live on your own dashboard.',
                'أنت مسجل كطاقم — مواعيدك موجودة في لوحة التحكم الخاصة بك.')) . '</p>', cb_chips_default());
        }
        $st = pdo()->prepare("SELECT a.*, du.first_name AS df, du.last_name AS dl FROM appointments a JOIN users du ON du.id = a.doctor_id
            WHERE a.patient_id = ? AND a.status='booked' AND a.date >= ? ORDER BY a.date, a.start_time LIMIT 3");
        $st->execute([$u['id'], date('Y-m-d')]);
        $rows = $st->fetchAll();
        if (!$rows) {
            cb_reply('<p>' . h(cb_t('You have no upcoming appointments. Want to book one?', 'لا توجد لديك مواعيد قادمة. هل تريد حجز موعد؟')) . '</p>',
                [cb_t('Find a doctor', 'أبحث عن طبيب'), cb_t('Earliest appointments', 'أقرب المواعيد')]);
        }
        $list = '<p>' . h(cb_t('Your upcoming appointments:', 'مواعيدك القادمة:')) . '</p><ul>';
        foreach ($rows as $r) {
            $list .= '<li>' . h(person_name($r['df'], $r['dl'], true)) . ' — ' . h(fmt_date($r['date']) . ', ' . $r['start_time']) . ' (' . h($r['ref']) . ')</li>';
        }
        $list .= '</ul>';
        cb_reply($list, [cb_t('Book an appointment', 'أريد حجز موعد'), cb_t('Cancel an appointment', 'إلغاء موعد')]);
    }

    // ---- How to book ----
    if (cb_has($q, ['book', 'appointment', 'reserve', 'schedul', 'احجز', 'حجز', 'موعد', 'اعمل موعد'])) {
        $u = current_user();
        $steps = cb_t(
            'Booking takes a minute: 1) Create an account or log in. 2) Open "Find a Doctor" and pick a specialist. 3) Choose a free day and time. 4) Confirm — you get a booking reference and a QR code right away.',
            'الحجز ياخذ دقيقة: 1) أنشئ حساباً أو سجل دخولك. 2) افتح "ابحث عن طبيب" واختر الاختصاصي. 3) اختر يوماً ووقتاً متاحاً. 4) أكّد — وستحصل على رقم حجز ورمز QR فوراً.');
        cb_reply('<p>' . h($steps) . '</p>',
            $u ? [cb_t('Find a doctor', 'أبحث عن طبيب'), cb_t('My appointments', 'مواعيدي')]
               : [cb_t('Find a doctor', 'أبحث عن طبيب'), cb_t('Sign up', 'إنشاء حساب')]);
    }

    // ---- Cancel / modify ----
    if (cb_has($q, ['cancel', 'reschedul', 'modify', 'change my', 'الغاء', 'الغي', 'عدل موعد', 'تعديل', 'تاجيل'])) {
        cb_reply(
            '<p>' . h(cb_t('You can cancel or reschedule from "My Appointments" in your account — cancellation is free. Open your appointments, choose the visit, then tap Cancel or Modify.',
                'تقدر تلغي أو تعيد جدولة موعدك من صفحة "مواعيدي" في حسابك — الإلغاء مجاني. افتح مواعيدك، اختر الزيارة، ثم اضغط إلغاء أو تعديل.')) . '</p>',
            [cb_t('My appointments', 'مواعيدي'), cb_t('Book an appointment', 'أريد حجز موعد')]
        );
    }

    // ---- Hours / location / contact ----
    if (cb_has($q, ['hour', 'open', 'close', 'working time', 'دوام', 'ساعات', 'تفتح', 'تسكر', 'اوقات العمل'])) {
        cb_reply('<p>' . h(cb_t('The clinic is open Saturday to Thursday, 9:00–18:00, and closed on Fridays. Online booking is available 24/7.',
            'العيادة مفتوحة من السبت إلى الخميس، 9:00–18:00، ومغلقة يوم الجمعة. الحجز عبر الإنترنت متاح 24/7.')) . '</p>', cb_chips_default());
    }
    if (cb_has($q, ['where', 'location', 'address', 'وين', 'مكان', 'عنوان'])) {
        cb_reply('<p>' . h(cb_t('We are in Gaza, Palestine. The exact address appears on your booking confirmation.',
            'نحن في غزة، فلسطين. العنوان التفصيلي يظهر في تأكيد الحجز.')) . '</p>', cb_chips_default());
    }
    if (cb_has($q, ['contact', 'phone', 'email', 'talk to a human', 'real person', 'تواصل', 'اتصال', 'ايميل', 'بريد', 'انسان حقيقي', 'موظف'])) {
        cb_reply(
            '<p>' . h(cb_t('You can reach the clinic team through the contact page — they reply to enquiries by email and in your account.',
                'تقدر توصل لفريق العيادة من صفحة التواصل — يردون على الاستفسارات بالبريد وفي حسابك.')) . '</p>',
            [],
            [['name' => cb_t('Contact & Enquiries', 'التواصل والاستفسارات'), 'dept' => '', 'rating' => '', 'next' => '', 'profile' => url('/contact'), 'book' => url('/contact'), 'book_label' => cb_t('Open', 'افتح')]]
        );
    }

    // ---- Price / cost ----
    if (cb_has($q, ['price', 'cost', 'fee', 'pay', 'سعر', 'كلفة', 'بكلف', 'دفع', 'مجاني'])) {
        cb_reply('<p>' . h(cb_t('Booking on OCM is free, and so is cancellation. Any visit fees are set by the clinic and shown before you confirm.',
            'الحجز على OCM مجاني، والإلغاء مجاني أيضاً. أي رسوم للزيارة تحددها العيادة وتظهر قبل التأكيد.')) . '</p>', cb_chips_default());
    }

    // ---- Health library ----
    if (cb_has($q, ['topic', 'article', 'advice', 'library', 'learn', 'مقالات', 'مواضيع', 'نصايح', 'مكتبة', 'معلومات صحية'])) {
        cb_reply(
            '<p>' . h(cb_t('Our Health Library has short articles written by the clinic team.', 'مكتبتنا الصحية فيها مقالات قصيرة كتبها فريق العيادة.')) . '</p>',
            [],
            [['name' => cb_t('Health Library', 'المكتبة الصحية'), 'dept' => '', 'rating' => '', 'next' => '', 'profile' => url('/topics'), 'book' => url('/topics'), 'book_label' => cb_t('Open', 'افتح')]]
        );
    }

    // ---- "Are you a bot?" — answer honestly, briefly ----
    if (cb_has($q, ['are you a bot', 'are you human', 'are you real', 'robot', 'انت بوت', 'انت روبوت', 'انت انسان', 'ذكاء اصطناعي'])) {
        cb_reply('<p>' . h(cb_t("I am the clinic's automated assistant — a simple helper, not a doctor and not a human. For medical questions, please book a visit.",
            'أنا المساعد الآلي للعيادة — مساعد بسيط، ولست طبيباً ولا إنساناً. للأسئلة الطبية احجز زيارة من فضلك.')) . '</p>', cb_chips_default());
    }

    // ---- Fallback ----
    cb_reply(
        '<p>' . h(cb_t('I did not quite get that. I can help with: finding a doctor by name or specialty, the earliest free appointments, how to book or cancel, clinic hours and contact.',
            'لم أفهم تماماً. أقدر أساعدك في: إيجاد طبيب بالاسم أو التخصص، أقرب المواعيد المتاحة، كيفية الحجز أو الإلغاء، ساعات الدوام والتواصل.')) . '</p>' .
        '<p class="muted">' . h(cb_t('Tip: try "cardiology" or "Dr. Haddad" or "earliest appointment".', 'جرّب مثلاً: "قلب" أو "د. حداد" أو "أقرب موعد".')) . '</p>',
        cb_chips_default()
    );
}
