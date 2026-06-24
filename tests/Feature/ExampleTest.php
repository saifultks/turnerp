<?php

test('the home route redirects guests to login', function () {
    $this->get('/')->assertRedirect(route('dashboard'));
    $this->get('/dashboard')->assertRedirect(route('login'));
});

test('the login page renders', function () {
    $this->get('/login')->assertStatus(200)->assertSee('Sign in');
});
