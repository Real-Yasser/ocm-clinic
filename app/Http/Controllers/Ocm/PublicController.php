<?php

namespace App\Http\Controllers\Ocm;

use App\Http\Controllers\Controller;

class PublicController extends Controller
{
    public function home() { home(); }
    public function topics_list() { topics_list(); }
    public function topic_show($id) { topic_show((int)$id); }
    public function doctors_search() { doctors_search(); }
    public function doctor_show($id) { doctor_show((int)$id); }
    public function api_slots() { api_slots(); }
    public function api_chat() { api_chat(); }
    public function contact() { contact(); }
    public function login_page() { login_page(); }
    public function logout_page() { logout_page(); }
    public function register_page() { register_page(); }
}
