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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'routing' => [
        'geocoder_url' => env(
            'ROUTING_GEOCODER_URL',
            'https://nominatim.openstreetmap.org'
        ),
        'router_url' => env(
            'ROUTING_API_URL',
            'https://router.project-osrm.org'
        ),
        'user_agent' => env(
            'ROUTING_USER_AGENT',
            'EWAMS-Zimba-Town-Council/1.0'
        ),
        'cache_days' => (int) env('ROUTING_CACHE_DAYS', 365),
    ],

];
