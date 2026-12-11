<?php

it('sends every other name of the shop to the same page on coisascomgosto.pt', function (string $host) {
    $this->get("https://{$host}/products/3?cor=2")
        ->assertStatus(301)
        ->assertRedirect('https://coisascomgosto.pt/products/3?cor=2');
})->with(['www.coisascomgosto.pt', 'coisascomgosto.com', 'www.coisascomgosto.com']);

it('serves coisascomgosto.pt itself, and the server\'s own health check', function (string $url) {
    $this->get($url)->assertOk();
})->with(['https://coisascomgosto.pt/', 'http://localhost:8000/']);
