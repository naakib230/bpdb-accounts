<?php

return [

    'erp' => [
        'endpoint' => env('ERP_ODATA_ENDPOINT'),
        'username' => env('ERP_ODATA_USERNAME'),
        'password' => env('ERP_ODATA_PASSWORD'),
        'timeout'  => (int) env('ERP_ODATA_TIMEOUT', 15),
    ],

    'admin_bootstrap' => [
        '140011111_password' => env('SYSTEM_ADMIN_140011111_INITIAL_PASSWORD'),
        '140038764_password' => env('SYSTEM_ADMIN_140038764_INITIAL_PASSWORD'),
    ],

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key'    => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
