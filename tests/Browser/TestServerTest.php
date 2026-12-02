<?php

/*
 * The plugin's own server, which every browser test goes through. See
 * BrowserTestCase for why a 204 must carry a length.
 */

it('answers a 204 with a length, so the request after it on the socket is not lost', function () {
    $page = visit('/');
    $page->script(<<<'JS'
        fetch('/api/storefront-events/', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-Requested-With': 'fetch'},
            body: JSON.stringify({kind: 'visit'}),
        }).then((response) => { window.answer = [response.status, response.headers.get('content-length')]; })
        JS);
    waitUntil($page, 'window.answer !== undefined');

    expect($page->script('window.answer'))->toBe([204, '0']);
});
