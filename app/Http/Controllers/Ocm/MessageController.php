<?php

namespace App\Http\Controllers\Ocm;

use App\Http\Controllers\Controller;

class MessageController extends Controller
{
    public function messages_page() { messages_page(); }
    public function messages_thread_page($id) { messages_thread_page((int)$id); }
    public function messages_send_form($id) { messages_send_form((int)$id); }
    public function api_inbox() { api_inbox(); }
    public function api_messages_poll($id) { api_messages_poll((int)$id); }
    public function api_messages_send($id) { api_messages_send((int)$id); }
    public function api_unread() { api_unread(); }
}
