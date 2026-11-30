<?php
// Arabic translation layer: translates rendered HTML text and common attributes via a dictionary.

function ar_dict(): array {
    static $d = null;
    if ($d !== null) return $d;
    $d = [];
    foreach (file(resource_path('i18n_ar.tsv'), FILE_IGNORE_NEW_LINES) as $line) {
        $p = explode("\t", $line, 2);
        if (count($p) === 2 && $p[0] !== '') $d[$p[0]] = $p[1];
    }
    return $d;
}

function ar_fragment_regex(): string {
    static $re = null;
    if ($re !== null) return $re;
    $keys = array_filter(array_keys(ar_dict()), fn($k) => mb_strlen($k) >= 3 && preg_match('/[A-Za-z]/', $k));
    usort($keys, fn($a, $b) => strlen($b) <=> strlen($a));
    $parts = array_map(fn($k) => preg_quote($k, '/'), $keys);
    return $re = '/(?<![A-Za-z@.\/-])(' . implode('|', $parts) . ')(?![A-Za-z@])/u';
}

function ar_rules(): array {
    return [
        ['/^Cancel the visit of (.+) at (.+)\?$/s', 'إلغاء زيارة {1} الساعة {2}؟'],
        ['/^Cancel the visit of (.+) on (.+)\?$/s', 'إلغاء زيارة {1} يوم {2}؟'],
        ['/^Cancel your appointment on (.+) at (.+)\? The slot will become free for others\.$/s', 'إلغاء موعدك يوم {1} الساعة {2}؟ سيصبح الوقت متاحاً للآخرين.'],
        ['/^Cancel your appointment on (.+) at (.+)\?$/s', 'إلغاء موعدك يوم {1} الساعة {2}؟'],
        ['/^Cancel appointment (.+)\?$/s', 'إلغاء الموعد {1}؟'],
        ['/^Delete appointment (.+)\?$/s', 'حذف الموعد {1}؟'],
        ['/^Delete (.+)\? Their appointments will be removed too\.$/s', 'حذف {1}؟ سيتم حذف مواعيده أيضاً.'],
        ['/^Delete the department "(.+)"\?$/s', 'حذف القسم "{1}"؟'],
        ['/^Delete the topic "(.+)"\?$/s', 'حذف الموضوع "{1}"؟'],
        ['/^Delete this enquiry from (.+)\?$/s', 'حذف استفسار {1}؟'],
        ['/^Remove the free slot at (.+) on (.+)\?$/s', 'حذف الموعد المتاح الساعة {1} يوم {2}؟'],
        ['/^Booking confirmed: (.+), ref (OCM-[A-Z0-9]+)\.$/s', 'تم تأكيد الحجز: {1}، رقم الحجز {2}.'],
        ['/^New booking from (.+) on (.+) at (.+)\.$/s', 'حجز جديد من {1} يوم {2} الساعة {3}.'],
        ['/^New enquiry from (.+): (.+)$/s', 'استفسار جديد من {1}: {2}'],
        ['/^New enquiry from (.+)\.$/s', 'استفسار جديد من {1}.'],
        ['/^Your appointment on (.+) at (.+) \(ref (.+)\) was cancelled by the clinic\.$/s', 'قامت العيادة بإلغاء موعدك يوم {1} الساعة {2} (رقم {3}).'],
        ['/^(.+) cancelled the appointment on (.+) at (.+) \(ref (.+)\)\.$/s', 'قام {1} بإلغاء الموعد يوم {2} الساعة {3} (رقم {4}).'],
        ['/^The clinic cancelled the appointment on (.+) at (.+) \(ref (.+)\)\.$/s', 'قامت العيادة بإلغاء الموعد يوم {1} الساعة {2} (رقم {3}).'],
        ['/^(.+) moved an appointment to (.+) at (.+)\.$/s', 'قام {1} بنقل موعد إلى {2} الساعة {3}.'],
        ['/^Your visit record from Dr\. (.+) is ready in My Medical File\.$/s', 'سجل زيارتك مع د. {1} جاهز في ملفك الطبي.'],
        ['/^Your visit with Dr\. (.+) is completed\. You can rate it in My Medical File\.$/s', 'اكتملت زيارتك مع د. {1}. يمكنك تقييمها من ملفك الطبي.'],
        ['/^New (\d)-star review from (.+)\.$/s', 'تقييم جديد ({1} نجوم) من {2}.'],
        ['/^Dr\. (.+) added a report to your medical file\.$/s', 'أضاف د. {1} تقريراً إلى ملفك الطبي.'],
        ['/^New message from (.+)$/s', 'رسالة جديدة من {1}'],
        ['/^The clinic replied to your enquiry: (.+)$/s', 'ردّت العيادة على استفسارك: {1}'],
        ['/^The clinic replied to your enquiry\.$/s', 'ردّت العيادة على استفسارك.'],
        ['/^Reminder: visit with (.+) on (.+) at (.+)\.$/s', 'تذكير: زيارة مع {1} يوم {2} الساعة {3}.'],
        ['/^Added (\d+) new time slots on (.+)\.$/s', 'تمت إضافة {1} مواعيد جديدة يوم {2}.'],
        ['/^Deleted (\d+) past appointment\(s\) from the system\.$/s', 'تم حذف {1} موعد سابق من النظام.'],
        ['/^User (.+) has been deleted\.$/s', 'تم حذف المستخدم {1}.'],
        ['/^Appointment updated\. Your booking reference stays the same: (.+)$/s', 'تم تحديث الموعد. يبقى رقم الحجز: {1}'],
        ['/^Choose a day and time with Dr\. (.+?)( \((.+)\))?\.$/s', 'اختر يوماً ووقتاً مع د. {1}{2}.'],
        ['/^Visit with Dr\. (.+) on (.+)$/s', 'زيارة مع د. {1} يوم {2}'],
        ['/^(\d+) doctor\(s\) found$/s', 'تم العثور على {1} طبيب'],
        ['/^Delete ALL (\d+) past appointments from the database\? This cannot be undone\.$/s', 'حذف كل المواعيد السابقة ({1}) من قاعدة البيانات؟ لا يمكن التراجع.'],
        ['/^(\d) stars$/s', '{1} نجوم'],
        ['/^(\d{4}-\d\d-\d\d): (completed|booked|cancelled) (\d+)$/s', '{1}: {2} {3}'],
        ['/^(\d+)\+ appointments$/s', '{1}+ موعد'],
        ['/^Welcome, Dr\. (.+)$/s', 'أهلاً د. {1}'],
        ['/^Hello, (.+)$/s', 'مرحباً {1}'],
        ['/^Today, (.+)$/s', 'اليوم، {1}'],
        ['/^Reply to (.+)$/s', 'الرد على {1}'],
        ['/^Published (.+) · OCM Clinic medical team$/s', 'نُشر {1} · الفريق الطبي في عيادة OCM'],
        ['/^Member since (.+)$/s', 'عضو منذ {1}'],
        ['/^Joined (.+)$/s', 'انضم {1}'],
    ];
}

function ar_text(string $s): string {
    $t = trim($s);
    if ($t === '' || !preg_match('/[A-Za-z]{2}/', $t)) return $s;
    $lead = substr($s, 0, strlen($s) - strlen(ltrim($s)));
    $trail = substr($s, strlen(rtrim($s)));
    $dec = html_entity_decode($t, ENT_QUOTES, 'UTF-8');
    $d = ar_dict();
    if (isset($d[$dec])) return $lead . htmlspecialchars($d[$dec], ENT_QUOTES, 'UTF-8', false) . $trail;
    foreach (ar_rules() as [$re, $tpl]) {
        if (preg_match($re, $dec, $m)) {
            $out = preg_replace_callback('/\{(\d)\}/', fn($x) => ar_text_plain($m[(int)$x[1]] ?? ''), $tpl);
            return $lead . htmlspecialchars($out, ENT_QUOTES, 'UTF-8', false) . $trail;
        }
    }
    $out = ar_text_plain($dec);
    if ($out === $dec) return $s;
    return $lead . htmlspecialchars($out, ENT_QUOTES, 'UTF-8', false) . $trail;
}

// Plain-text translation (no HTML escaping): exact match, then fragments.
function ar_text_plain(string $t): string {
    static $st = ['completed' => 'مكتمل', 'booked' => 'محجوز', 'cancelled' => 'ملغي'];
    if (isset($st[$t])) return $st[$t];
    $d = ar_dict();
    $t = trim($t);
    if ($t === '') return $t;
    if (isset($d[$t])) return $d[$t];
    $changed = false;
    $out = preg_replace_callback(ar_fragment_regex(), function ($m) use ($d, &$changed) { $changed = true; return $d[$m[1]] ?? $m[1]; }, $t);
    if ($changed || preg_match('/\bDr\.|\d/', $t)) {
        static $small = ['Dr.' => 'د.', 'Ref' => 'مرجع', ' at ' => ' الساعة ', ' on ' => ' يوم ', ' with ' => ' مع ', ' from ' => ' من ', ' to ' => ' إلى ', '(admin)' => '(مدير)', '(doctor)' => '(طبيب)', '(patient)' => '(مريض)'];
        $out = strtr($out, $small);
    }
    return $out;
}

function ar_translate(string $html): string {
    $segs = preg_split('/(<script\b.*?<\/script>|<style\b.*?<\/style>|<!--.*?-->)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    foreach ($segs as $i => $seg) {
        if ($i % 2 === 1) continue;
        // multi-line text nodes (topic bodies) are translated line by line
        $seg = preg_replace_callback('/>([^<>]+)</', function ($m) {
            $txt = $m[1];
            if (strpos($txt, "\n") !== false && trim($txt) !== '') {
                $lines = explode("\n", $txt);
                foreach ($lines as &$ln) $ln = ar_text($ln);
                return '>' . implode("\n", $lines) . '<';
            }
            return '>' . ar_text($txt) . '<';
        }, $seg);
        $seg = preg_replace_callback('/\b(placeholder|title|aria-label|alt|data-confirm|data-confirm-label)="([^"]*)"/', function ($m) {
            return $m[1] . '="' . ar_text($m[2]) . '"';
        }, $seg);
        $segs[$i] = $seg;
    }
    return implode('', $segs);
}
