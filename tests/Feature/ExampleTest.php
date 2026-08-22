<?php

test('the health endpoint returns a successful response', function () {
    $response = $this->get('/up');

    $response->assertStatus(200);
});

test('the api responds with json', function () {
    $response = $this->getJson('/api/ping');

    $response->assertOk()->assertExactJson(['message' => 'pong']);
});
