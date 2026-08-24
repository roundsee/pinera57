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

    'xendit' => [
        'secret_key' => env('XENDIT_SECRET_KEY'),
        'callback_token' => env('XENDIT_CALLBACK_TOKEN'),
        'invoice_duration' => (int) env('XENDIT_INVOICE_DURATION', 86400),
    ],

    'pos' => [
        'shipper_zipcode' => env('POS_SHIPPER_ZIPCODE', env('POS_ORIGIN_POSTAL_CODE', '40115')),
        'default_weight' => (int) env('POS_DEFAULT_WEIGHT', 500),
        'default_length' => (int) env('POS_DEFAULT_LENGTH', 10),
        'default_width' => (int) env('POS_DEFAULT_WIDTH', 10),
        'default_height' => (int) env('POS_DEFAULT_HEIGHT', 10),

        'proxy' => [
            'enabled' => filter_var(env('POS_PROXY_ENABLED', false), FILTER_VALIDATE_BOOL),
            'endpoint' => env('POS_PROXY_ENDPOINT'),
            'token' => env('POS_PROXY_TOKEN', env('PROXY_SECRET_TOKEN')),
        ],

        'v1' => [
            'endpoint' => env('POS_ENDPOINT', 'https://api.posindonesia.co.id:8245/'),
            'user_id' => env('POS_USER_ID'),
            'customer_id' => env('POS_CUSTOMER_ID'),
            'member_id' => env('POS_MEMBER_ID'),
            'customer_type' => env('POS_CUSTOMER_TYPE', '4'),
            'xpos_user' => env('POS_XPOS_USER'),
            'xpos_password' => env('POS_XPOS_PASSWORD'),
            'consumer' => env('POS_CONSUMER'),
            'secret' => env('POS_SECRET'),
        ],

        'v2' => [
            'endpoint' => env('POS_V2_ENDPOINT'),
            'user_id' => env('POS_V2_USER_ID'),
            'customer_id' => env('POS_V2_CUSTOMER_ID'),
            'member_id' => env('POS_V2_MEMBER_ID'),
            'customer_type' => env('POS_V2_CUSTOMER_TYPE', '4'),
            'xpos_user' => env('POS_V2_XPOS_USER'),
            'xpos_password' => env('POS_V2_XPOS_PASSWORD'),
            'consumer' => env('POS_V2_CONSUMER'),
            'secret' => env('POS_V2_SECRET'),
        ],

        'v2_emails' => array_values(array_filter(array_map('trim', explode(',', (string) env('POS_V2_EMAILS', ''))))),
    ],

];
