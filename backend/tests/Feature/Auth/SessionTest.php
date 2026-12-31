<?php

declare(strict_types=1);

use App\Models\User;

// Come nel login: la richiesta arriva dal Vite di sviluppo, quindi Sanctum fa partire la sessione.
beforeEach(function () {
    config(['sanctum.stateful' => ['localhost:5173']]);
    $this->withHeaders(['Origin' => 'http://localhost:5173']);
});

// Il logout risponde 204 e l'utente non risulta più connesso.
it('logs out the user', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->postJson('/api/v1/logout')->assertNoContent();

    $this->assertGuest();
});

// Il logout si può ripetere: senza nessuno connesso risponde ancora 204.
it('answers 204 to a logout when nobody is logged in', function () {
    $this->postJson('/api/v1/logout')->assertNoContent();
});

// Con API_READ_ONLY acceso il logout funziona.
it('still logs out when the API is read-only', function () {
    config(['api.read_only' => true]);
    $this->actingAs(User::factory()->create());

    $this->postJson('/api/v1/logout')->assertNoContent();

    $this->assertGuest();
});

// Senza utente connesso GET /user risponde 401.
it('answers 401 on /user when nobody is logged in', function () {
    $this->getJson('/api/v1/user')->assertUnauthorized();
});

// Con un utente connesso GET /user risponde 200 con id, nome ed email, mai la password.
it('returns the logged in user', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->getJson('/api/v1/user')
        ->assertOk()
        ->assertExactJson(['data' => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ]]);
});
