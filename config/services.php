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

    /*
    |--------------------------------------------------------------------------
    | Kakao OAuth (Laravel Socialite + socialiteproviders/kakao)
    |--------------------------------------------------------------------------
    |
    | Socialite::driver('kakao') 와 동일한 키 이름이어야 한다.
    | Kakao 개발자 콘솔 Redirect URI 와 redirect 값이 정확히 일치해야 한다.
    | config:cache 사용 시 .env 변경만으로는 반영되지 않으므로 cache clear 필요.
    |
    */
    'kakao' => [
        // REST API 앱 키 (카카오 개발자 콘솔)
        'client_id' => env('KAKAO_CLIENT_ID'),
        // 네이티브/일부 앱 유형은 비워 둘 수 있음 (nullable)
        'client_secret' => env('KAKAO_CLIENT_SECRET'),
        // 미설정 시 APP_URL + /auth/kakao/callback (routes/web.php 콜백 경로와 동일)
        'redirect' => env(
            'KAKAO_REDIRECT_URI',
            rtrim((string) env('APP_URL', 'http://localhost'), '/').'/auth/kakao/callback'
        ),
    ],

];
