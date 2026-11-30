<?php

namespace App\Http\Controllers\Ocm;

use App\Http\Controllers\Controller;

class PatientController extends Controller
{
    public function patient_dashboard() { patient_dashboard(); }
    public function book_page() { book_page(); }
    public function confirmation_page($ref) { confirmation_page($ref); }
    public function patient_appointments() { patient_appointments(); }
    public function cancel_appointment($id) { cancel_appointment((int)$id); }
    public function modify_page($id) { modify_page((int)$id); }
    public function profile_page() { profile_page(); }
    public function my_enquiries() { my_enquiries(); }
}
