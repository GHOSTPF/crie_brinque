<?php

use Laravel\Sanctum\Sanctum;

return [

    /*
    |--------------------------------------------------------------------------
    | Domínios stateful
    |--------------------------------------------------------------------------
    |
    | A SPA autentica com tokens de API (Authorization: Bearer). Nenhum domínio
    | é tratado como stateful, evitando dependência de cookies/CSRF.
    |
    */

    'stateful' => array_filter(explode(',', env('SANCTUM_STATEFUL_DOMAINS', ''))),

    'guard' => ['web'],

    /*
    | Tempo de vida dos tokens em minutos (padrão: 7 dias).
    */
    'expiration' => (int) env('SANCTUM_TOKEN_EXPIRATION', 10080),

    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', 'pc3d_'),

    'middleware' => [
        'authenticate_session' => Laravel\Sanctum\Http\Middleware\AuthenticateSession::class,
        'encrypt_cookies' => Illuminate\Cookie\Middleware\EncryptCookies::class,
        'validate_csrf_token' => Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ],

];
