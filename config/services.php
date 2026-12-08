<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    'mdm' => [
        'enabled' => filter_var(env('MDM_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'base_url' => rtrim((string) env('MDM_BASE_URL', 'https://mdm.putraharapan.my.id'), '/'),
        'timeout' => (int) env('MDM_TIMEOUT', 8),
        'api_token' => env('MDM_API_TOKEN'),
        'sso_login_url' => env('MDM_SSO_LOGIN_URL'),
        'sso_profile_url' => env('MDM_SSO_PROFILE_URL'),
        'integration_token' => env('SIAKRE_INTEGRATION_TOKEN'),
        'auto_assign_mdm_operators' => filter_var(env('MDM_AUTO_ASSIGN_OPERATORS', true), FILTER_VALIDATE_BOOLEAN),
    ],

];
