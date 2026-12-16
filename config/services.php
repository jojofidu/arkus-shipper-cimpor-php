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

    /*
    |--------------------------------------------------------------------------
    | Sign-in providers (Laravel Socialite)
    |--------------------------------------------------------------------------
    |
    | "allowed_organisations" optionally restricts who may sign in: Microsoft
    | tenant (directory) IDs, or Google Workspace domains. Leave the .env value
    | empty to allow any account. A relative "redirect" is resolved against
    | APP_URL, and must match the redirect URI registered with the provider.
    |
    */

    'microsoft' => [
        'client_id' => env('MICROSOFT_CLIENT_ID'),
        'client_secret' => env('MICROSOFT_CLIENT_SECRET'),
        'redirect' => '/auth/microsoft/callback',
        'tenant' => env('MICROSOFT_TENANT', 'common'),
        'allowed_organisations' => array_values(array_filter(array_map(trim(...), explode(',', (string) env('MICROSOFT_ALLOWED_TENANTS', ''))))),
        'include_tenant_info' => filled(env('MICROSOFT_ALLOWED_TENANTS')),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => '/auth/google/callback',
        // Added to Socialite's default scopes (openid, profile, email) so the phone number can be read from the People API.
        'scopes' => ['https://www.googleapis.com/auth/user.phonenumbers.read'],
        'allowed_organisations' => array_values(array_filter(array_map(trim(...), explode(',', (string) env('GOOGLE_ALLOWED_DOMAINS', ''))))),
    ],

];
