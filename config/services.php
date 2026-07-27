<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google' => [
        'client_id'     => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect'      => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    ],

    'siakad' => [
        // SKKM auth endpoint. Override via SIAKAD_LOGIN_URL in .env.
        // Contract: POST form username+password+kd_group+aksi=login-cek → {"success":bool,"data":{"mhsnama","nm_jenjang_prodi",...}}
        'login_url' => env('SIAKAD_LOGIN_URL', 'https://skkm.polinema.ac.id/login/login_aksi.php'),

        // SKKM requires a role/group discriminator alongside username+password.
        // 3 = MAHASISWA (students). Override via SIAKAD_KD_GROUP if needed.
        'group' => (int) env('SIAKAD_KD_GROUP', 3),
    ],

];
