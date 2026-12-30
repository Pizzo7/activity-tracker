<?php

test('the home page sends visitors to the dashboard', function () {
    $response = $this->get(route('home'));

    $response->assertRedirect('/dashboard');
});

test('links are secure when the host passes on a secure request', function () {
    $response = $this->withHeader('X-Forwarded-Proto', 'https')->get('/dashboard');

    expect($response->headers->get('Location'))->toStartWith('https://');
});
