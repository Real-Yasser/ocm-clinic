<?php

namespace App\Http\Controllers\Ocm;

use App\Http\Controllers\Controller;

class AdminController extends Controller
{
    public function admin_dashboard() { admin_dashboard(); }
    public function admin_users() { admin_users(); }
    public function admin_user_add() { admin_user_form(null); }
    public function admin_user_edit($id) { admin_user_form((int)$id); }
    public function admin_user_delete($id) { admin_user_delete((int)$id); }
    public function admin_appointments() { admin_appointments(); }
    public function admin_delete_past() { admin_delete_past(); }
    public function admin_delete_appointment($id) { admin_delete_appointment((int)$id); }
    public function admin_enquiries() { admin_enquiries(); }
    public function admin_enquiry_reply($id) { admin_enquiry_reply((int)$id); }
    public function admin_enquiry_delete($id) { admin_enquiry_delete((int)$id); }
    public function admin_topics() { admin_topics(); }
    public function admin_departments() { admin_departments(); }
}
