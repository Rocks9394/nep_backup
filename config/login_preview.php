<?php

/*
|--------------------------------------------------------------------------
| Login page preview
|--------------------------------------------------------------------------
|
| Settings of the redesigned login page at /login-preview, which is reviewed
| here before it replaces the live /login page. Added for the login preview;
| the live login does not read this file.
|
*/

return [

    'recaptcha' => [
        'site_key' => env('LOGIN_RECAPTCHA_SITE_KEY', env('GOOGLE_RECAPTCHA_KEY')),
        'secret_key' => env('LOGIN_RECAPTCHA_SECRET', env('GOOGLE_RECAPTCHA_SECRET')),
        'verify_url' => 'https://www.google.com/recaptcha/api/siteverify',
        'allowed_hostnames' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'LOGIN_RECAPTCHA_HOSTNAMES',
            (function (): string {
                $host = (string) parse_url((string) env('APP_URL', ''), PHP_URL_HOST);

                return $host === '' ? '' : $host.','.(str_starts_with($host, 'www.') ? substr($host, 4) : 'www.'.$host);
            })(),
        ))))),

        'allow_test_keys' => env('APP_ENV', 'production') === 'local',
    ],


    'max_attempts' => 5,
    'failure_window_seconds' => 900,
    'lockout_steps' => [60, 300, 900],
    'lockout_memory_seconds' => 86400,
    'account_max_attempts' => 20,

    'account_window_seconds' => 3600,

    'support_email' => env('LOGIN_SUPPORT_EMAIL', 'schools@seqfast.com'),
    'support_phone' => env('LOGIN_SUPPORT_PHONE', '+91 9810259395'),
    'support_hours' => env('LOGIN_SUPPORT_HOURS', 'Mon–Fri, 09:00am–06:30pm IST'),

    'social' => [
        'facebook' => env('GOFORFIT_FACEBOOK_URL', 'https://www.facebook.com/fitness365india'),
        'instagram' => env('GOFORFIT_INSTAGRAM_URL', 'https://www.instagram.com/fitness365.me'),
        'youtube' => env('GOFORFIT_YOUTUBE_URL', 'https://www.youtube.com/Fitness365india'),
        'linkedin' => env('GOFORFIT_LINKEDIN_URL', 'https://www.linkedin.com/company/sequoia-fitness-and-sports-technology-pvt.-ltd.-s-fast-/posts/'),
        'x' => env('GOFORFIT_X_URL'),
    ],

];
