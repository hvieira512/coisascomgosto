<?php

it('sends every other name of the shop to the same page on coisascomgosto.com', function (string $host) {
    $this->get("https://{$host}/products/3?cor=2")
        ->assertStatus(301)
        ->assertRedirect('https://coisascomgosto.com/products/3?cor=2');
})->with(['www.coisascomgosto.com', 'coisascomgosto.pt', 'www.coisascomgosto.pt']);

it('serves coisascomgosto.com itself, and the server\'s own health check', function (string $url) {
    $this->get($url)->assertOk();
})->with(['https://coisascomgosto.com/', 'http://localhost:8000/']);
