<?php

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('registration saves phone number and split first and last name', function () {
    $response = $this->post('/register', [
        'name' => 'Maria Santos',
        'email' => 'maria@example.com',
        'phone' => '09171234567',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $user = \App\Models\User::where('email', 'maria@example.com')->firstOrFail();
    expect($user->phone)->toBe('09171234567')
        ->and($user->first_name)->toBe('Maria')
        ->and($user->last_name)->toBe('Santos')
        ->and($user->is_active)->toBeTrue();
});
