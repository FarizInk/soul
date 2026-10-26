<?php

// Public registration is disabled in config/fortify.php.

test('registration screen is not available', function () {
    $this->get('/register')->assertNotFound();
});

test('users cannot register', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    $this->assertGuest();
});
