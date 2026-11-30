<?php

namespace App\Http\Controllers\Ocm;

use App\Http\Controllers\Controller;

class FeatureController extends Controller
{
    public function confirmation_pdf($ref) { confirmation_pdf($ref); }
    public function verify_booking($ref) { verify_booking($ref); }
    public function review_page($id) { review_page((int)$id); }
    public function patient_records() { patient_records(); }
    public function notifications_page() { notifications_page(); }
    public function notification_go($id) { notification_go((int)$id); }
    public function notifications_read_all() { notifications_read_all(); }
    public function notifications_clear() { notifications_clear(); }
    public function set_language($lang) { set_language($lang); }
    public function doctor_calendar() { doctor_calendar(); }
    public function doctor_visit($id) { doctor_visit((int)$id); }
}
