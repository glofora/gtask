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
    | Seeder Configuration (Managed via .env)
    |--------------------------------------------------------------------------
    */
    'seed_admin_email' => env('GTASK_SEED_ADMIN_EMAIL', 'jibin@gtask.test'),

    'seed_password' => env('GTASK_SEED_PASSWORD'),
];
