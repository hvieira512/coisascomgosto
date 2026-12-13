<?php

// The CSRF defence rests on this file (App\Http\Middleware\AuthenticateApi): a
// cross-site fetch() may not send X-Requested-With, and never the cookie.
return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => ['*'],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
