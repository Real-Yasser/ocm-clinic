<?php
// OCM front controller and router.
// Layouts: split (public/ next to app/) or flat (app/ inside docroot, protected by .htaccess).
$boot = dirname(__DIR__) . '/app/bootstrap.php';
if (!file_exists($boot)) $boot = __DIR__ . '/app/bootstrap.php';
require_once $boot;

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');
if ($base !== '' && $base !== '/' && str_starts_with($uri, $base)) $uri = substr($uri, strlen($base));
$uri = '/' . trim($uri, '/');
if ($uri === '/') $uri = '/';

$routes = [
    ['GET',  '#^/$#', fn() => home()],
    ['GET',  '#^/topics$#', fn() => topics_list()],
    ['GET',  '#^/topics/(\d+)$#', fn($m) => topic_show((int)$m[1])],
    ['GET',  '#^/doctors$#', fn() => doctors_search()],
    ['GET',  '#^/doctors/(\d+)$#', fn($m) => doctor_show((int)$m[1])],
    ['GET',  '#^/api/slots$#', fn() => api_slots()],
    ['POST', '#^/api/assistant$#', fn() => api_chat()],
    ['BOTH', '#^/contact$#', fn() => contact()],
    ['BOTH', '#^/login$#', fn() => login_page()],
    ['GET',  '#^/logout$#', fn() => logout_page()],
    ['BOTH', '#^/register$#', fn() => register_page()],

    ['GET',  '#^/dashboard$#', fn() => patient_dashboard()],
    ['BOTH', '#^/book$#', fn() => book_page()],
    ['GET',  '#^/confirmation/([A-Z0-9\-]+)$#', fn($m) => confirmation_page($m[1])],
    ['GET',  '#^/confirmation/([A-Z0-9\-]+)/pdf$#', fn($m) => confirmation_pdf($m[1])],
    ['GET',  '#^/verify/([A-Z0-9\-]+)$#', fn($m) => verify_booking($m[1])],
    ['GET',  '#^/appointments$#', fn() => patient_appointments()],
    ['POST', '#^/appointments/(\d+)/cancel$#', fn($m) => cancel_appointment((int)$m[1])],
    ['BOTH', '#^/appointments/(\d+)/modify$#', fn($m) => modify_page((int)$m[1])],
    ['BOTH', '#^/profile$#', fn() => profile_page()],
    ['GET',  '#^/my-enquiries$#', fn() => my_enquiries()],
    ['BOTH', '#^/appointments/(\d+)/review$#', fn($m) => review_page((int)$m[1])],
    ['GET',  '#^/records$#', fn() => patient_records()],
    ['GET',  '#^/notifications$#', fn() => notifications_page()],
    ['GET',  '#^/notifications/(\d+)/go$#', fn($m) => notification_go((int)$m[1])],
    ['POST', '#^/notifications/read-all$#', fn() => notifications_read_all()],
    ['POST', '#^/notifications/clear$#', fn() => notifications_clear()],
    ['GET',  '#^/messages$#', fn() => messages_page()],
    ['GET',  '#^/messages/(\d+)$#', fn($m) => messages_thread_page((int)$m[1])],
    ['POST', '#^/messages/(\d+)$#', fn($m) => messages_send_form((int)$m[1])],
    ['GET',  '#^/api/messages$#', fn() => api_inbox()],
    ['GET',  '#^/api/messages/(\d+)$#', fn($m) => api_messages_poll((int)$m[1])],
    ['POST', '#^/api/messages/(\d+)$#', fn($m) => api_messages_send((int)$m[1])],
    ['GET',  '#^/api/unread$#', fn() => api_unread()],
    ['GET',  '#^/lang/(ar|en)$#', fn($m) => set_language($m[1])],

    ['GET',  '#^/doctor$#', fn() => doctor_dashboard()],
    ['POST', '#^/doctor/appointments/(\d+)/complete$#', fn($m) => complete_appointment((int)$m[1])],
    ['BOTH', '#^/doctor/availability$#', fn() => availability_page()],
    ['GET',  '#^/doctor/calendar$#', fn() => doctor_calendar()],
    ['GET',  '#^/doctor/patients$#', fn() => doctor_patients()],
    ['BOTH', '#^/doctor/visit/(\d+)$#', fn($m) => doctor_visit((int)$m[1])],
    ['GET',  '#^/doctor/patients/(\d+)$#', fn($m) => doctor_patient_profile((int)$m[1])],
    ['BOTH', '#^/doctor/patients/(\d+)/record$#', fn($m) => doctor_patient_record((int)$m[1])],

    ['GET',  '#^/admin$#', fn() => admin_dashboard()],
    ['GET',  '#^/admin/users$#', fn() => admin_users()],
    ['BOTH', '#^/admin/users/add$#', fn() => admin_user_form(null)],
    ['BOTH', '#^/admin/users/(\d+)/edit$#', fn($m) => admin_user_form((int)$m[1])],
    ['POST', '#^/admin/users/(\d+)/delete$#', fn($m) => admin_user_delete((int)$m[1])],
    ['GET',  '#^/admin/appointments$#', fn() => admin_appointments()],
    ['POST', '#^/admin/appointments/delete-past$#', fn() => admin_delete_past()],
    ['POST', '#^/admin/appointments/(\d+)/delete$#', fn($m) => admin_delete_appointment((int)$m[1])],
    ['GET',  '#^/admin/enquiries$#', fn() => admin_enquiries()],
    ['POST', '#^/admin/enquiries/(\d+)/reply$#', fn($m) => admin_enquiry_reply((int)$m[1])],
    ['POST', '#^/admin/enquiries/(\d+)/delete$#', fn($m) => admin_enquiry_delete((int)$m[1])],
    ['BOTH', '#^/admin/topics$#', fn() => admin_topics()],
    ['BOTH', '#^/admin/departments$#', fn() => admin_departments()],
];

foreach ($routes as [$m, $re, $fn]) {
    if ($m !== 'BOTH' && $m !== $method) continue;
    if (preg_match($re, $uri, $matches)) {
        $fn($matches);
        exit;
    }
}

http_response_code(404);
render('Page not found', view('error', ['code' => 404, 'message' => 'The page you are looking for does not exist.']));
