<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Signing Secret
    |--------------------------------------------------------------------------
    |
    | The secret used to sign and verify every access token. Dedicate a value
    | for JWT in production instead of reusing the application key.
    |
    */

    'secret' => env('JWT_SECRET', env('APP_KEY')),

    'algorithm' => env('JWT_ALGORITHM', 'HS256'),

    /*
    |--------------------------------------------------------------------------
    | Token Lifetime
    |--------------------------------------------------------------------------
    |
    | Access tokens are short lived. Clients exchange a valid token for a new
    | one through the refresh endpoint before this many minutes pass.
    |
    */

    'ttl' => (int) env('JWT_TTL', 60),

    'issuer' => env('JWT_ISSUER', env('APP_URL', 'http://localhost')),

];
