<?php

namespace App\Http\Controllers\Ocm;

use App\Http\Controllers\Controller;

class DoctorController extends Controller
{
    public function doctor_dashboard() { doctor_dashboard(); }
    public function complete_appointment($id) { complete_appointment((int)$id); }
    public function availability_page() { availability_page(); }
    public function doctor_patients() { doctor_patients(); }
    public function doctor_patient_profile($id) { doctor_patient_profile((int)$id); }
    public function doctor_patient_record($id) { doctor_patient_record((int)$id); }
}
