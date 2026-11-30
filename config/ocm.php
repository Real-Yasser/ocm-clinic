<?php

return [
    'name' => 'OCM — Online Clinic Management',
    'short' => 'OCM Clinic',
    'mail_enabled' => false,
    'mail_from' => env('OCM_MAIL_FROM', 'no-reply@ocm.clinic'),
    'setup_token' => env('OCM_SETUP_TOKEN', ''),
];
