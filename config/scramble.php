<?php

return [
    'api_path' => 'api',

    'info' => [
        'version' => '2.0',
        'description' => "Catalog API for CoisasComGosto.\n\n"
            .'A product has a required **product type** and may also be made of several **materials**, '
            .'declare a **default size**, list the **sizes** it is available in, and carry **variants** — '
            .'one per **colour set** it is offered in. It is in a **collection** through those colour sets.'
            ."\n\n"
            .'Catalog reads are public. Every write, and the reads of accounts, contacts, analytics and `/auth/me`, '
            .'needs a **bearer token**: POST `/auth/login` for a token pair, then `/auth/refresh` when the access token expires.'
            ."\n\n"
            .'Every error is `{"message": "…"}`. A request that fails validation is **400** and adds '
            .'`"errors": {"field": ["…"]}`; an id in the body that names nothing is one of those. '
            .'**404** means nothing is at the address, **409** that a name is already taken.',
    ],

    'ui' => [
        'title' => 'CoisasComGosto API',
    ],

    // For the owners only: the page runs a CDN script outside the site's CSP,
    // and a stranger has no use for the map of the write API.
    'middleware' => ['web', 'auth'],

    // The padlocks are set in AppServiceProvider: a scheme object here would
    // make the configuration impossible to cache.
    'security_strategy' => null,
];
