<?php

declare(strict_types=1);

use App\Models\User;

// Qui non c'è l'Origin del frontend: la richiesta non ha la sessione e login e logout rispondono 403, non 500.
it('refuses the login when the request has no session', function () {
    $user = User::factory()->create();

    $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])
        ->assertForbidden();

    $this->assertGuest();
});

it('refuses the logout when the request has no session', function () {
    $this->postJson('/api/v1/logout')->assertForbidden();
});
