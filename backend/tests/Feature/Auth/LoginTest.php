<?php

declare(strict_types=1);

use App\Models\User;

// Sanctum fa partire la sessione solo se la richiesta arriva da un dominio della lista: qui è il Vite di sviluppo.
beforeEach(function () {
    config(['sanctum.stateful' => ['localhost:5173']]);
    $this->withHeaders(['Origin' => 'http://localhost:5173']);
});

// Con email e password giuste la risposta è 204 e l'utente risulta connesso.
it('logs in with the right credentials', function () {
    $user = User::factory()->create();

    $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])
        ->assertNoContent();

    $this->assertAuthenticatedAs($user);
});

// Con la password sbagliata la risposta è 422 con l'errore su email e nessuna sessione parte.
it('rejects a wrong password with 422', function () {
    $user = User::factory()->create();

    $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'wrong'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);

    $this->assertGuest();
});

// Un'email che non esiste riceve la stessa risposta: non si può scoprire chi è registrato.
it('rejects an unknown email with the same 422', function () {
    $this->postJson('/api/v1/login', ['email' => 'nessuno@example.com', 'password' => 'password'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);

    $this->assertGuest();
});

// Se mancano i campi la validazione risponde 422 su tutti e due.
it('requires email and password', function () {
    $this->postJson('/api/v1/login', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password']);
});

// Un'email mandata come array non rompe il limite di tentativi: risponde 422, non 500.
it('answers 422 when the email is an array', function () {
    $this->postJson('/api/v1/login', ['email' => ['a@example.com'], 'password' => 'password'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

// Il limite è di 5 tentativi al minuto: il sesto riceve 429 anche con la password giusta.
it('answers 429 after 5 attempts in a minute with the same email', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $i) {
        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertUnprocessable();
    }

    $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])
        ->assertStatus(429);
});

// Maiuscole e minuscole nell'email contano come la stessa email.
it('counts the same email written with different capitals together', function () {
    $user = User::factory()->create(['email' => 'mario@example.com']);

    foreach (range(1, 5) as $i) {
        $this->postJson('/api/v1/login', ['email' => 'MARIO@example.com', 'password' => 'wrong'])
            ->assertUnprocessable();
    }

    $this->postJson('/api/v1/login', ['email' => 'mario@example.com', 'password' => 'password'])
        ->assertStatus(429);
});

// Ogni email ha il suo conteggio: chi ha finito i tentativi non blocca un'altra email dallo stesso indirizzo.
it('counts the attempts of every email on its own', function () {
    $blocked = User::factory()->create();
    $other = User::factory()->create();

    foreach (range(1, 5) as $i) {
        $this->postJson('/api/v1/login', ['email' => $blocked->email, 'password' => 'wrong']);
    }

    $this->postJson('/api/v1/login', ['email' => $other->email, 'password' => 'password'])
        ->assertNoContent();
});

// Con API_READ_ONLY acceso il login funziona e la scrittura degli ingredienti dà ancora 405.
it('still logs in when the API is read-only', function () {
    config(['api.read_only' => true]);
    $user = User::factory()->create();

    $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])
        ->assertNoContent();

    $this->postJson('/api/v1/ingredients', [
        'name' => 'Farina 00',
        'unit' => 'kg',
        'price_cents' => 120,
    ])->assertStatus(405);
});
