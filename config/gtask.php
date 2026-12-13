<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Demo Mode (Role Preview / Demo Reset)
    |--------------------------------------------------------------------------
    | When false (recommended in production), only authenticated Super Admins
    | can preview other roles, and demo reset / unauthenticated access are off.
    */
    'demo_mode' => filter_var(env('GTASK_DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Self-Service Registration & Google Sign Up
    |--------------------------------------------------------------------------
    */
    'allow_registration' => filter_var(env('GTASK_ALLOW_REGISTRATION', true), FILTER_VALIDATE_BOOLEAN),

    'default_signup_role' => env('GTASK_DEFAULT_SIGNUP_ROLE', 'member'),

    /*
    |--------------------------------------------------------------------------
    | Server Storage & Admin Approval Governance (Managed via .env)
    |--------------------------------------------------------------------------
    */
    'daily_upload_limit_mb' => max(1, (int) env('GTASK_DAILY_UPLOAD_LIMIT_MB', 100)),

    'account_approval_email' => env('ACCOUNT_APPROVAL_EMAIL') ?: env('GTASK_APPROVAL_EMAIL'),

    'upload_limit_request_email' => env('UPLOAD_LIMIT_REQUEST_EMAIL')
        ?: env('GTASK_REQUEST_EMAIL')
        ?: env('ACCOUNT_APPROVAL_EMAIL')
        ?: env('GTASK_APPROVAL_EMAIL'),

    'approval_email' => env('ACCOUNT_APPROVAL_EMAIL') ?: env('GTASK_APPROVAL_EMAIL'),

    'request_email' => env('UPLOAD_LIMIT_REQUEST_EMAIL')
        ?: env('GTASK_REQUEST_EMAIL')
        ?: env('ACCOUNT_APPROVAL_EMAIL')
        ?: env('GTASK_APPROVAL_EMAIL'),

    /*
    |--------------------------------------------------------------------------
    | Support & Contact Details (Managed via .env)
    |--------------------------------------------------------------------------
    */
    'contact_us_url' => env('SUPPORT_CONTACT_URL', 'https://glofora.com/contact-us.php'),

    'whatsapp_number' => env('SUPPORT_WHATSAPP_NUMBER', '+91 6282 152 002'),

    'whatsapp_url' => env('SUPPORT_WHATSAPP_URL', 'https://wa.me/916282152002'),

    'support_email' => env('SUPPORT_EMAIL', 'info@glofora.com'),

    /*
    |--------------------------------------------------------------------------
    | Seeder Configuration (Managed via .env)
    |--------------------------------------------------------------------------
    */
    'seed_admin_email' => env('GTASK_SEED_ADMIN_EMAIL', 'jibin@gtask.test'),

    'seed_password' => env('GTASK_SEED_PASSWORD'),
];
