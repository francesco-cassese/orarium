<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Hash;

// Le password di questi test sono inventate: non sono quella dell'utente vero.

// Con dati giusti crea l'utente, salva la password con l'hash e non la scrive nell'output.
it('creates a user with a hashed password', function () {
    $password = 'made-up-test-password';

    $this->artisan('user:create me@example.com Francesco')
        ->expectsQuestion('Password', $password)
        ->expectsQuestion('Repeat the password', $password)
        ->doesntExpectOutputToContain($password)
        ->assertSuccessful();

    $user = User::where('email', 'me@example.com')->firstOrFail();

    expect($user->name)->toBe('Francesco')
        ->and($user->password)->not->toBe($password)
        ->and(Hash::check($password, $user->password))->toBeTrue();
});

// L'utente creato dal comando può fare il login con POST /api/v1/login.
it('creates a user who can log in', function () {
    $password = 'made-up-test-password';

    $this->artisan('user:create me@example.com Francesco')
        ->expectsQuestion('Password', $password)
        ->expectsQuestion('Repeat the password', $password)
        ->assertSuccessful();

    config(['sanctum.stateful' => ['localhost:5173']]);

    $this->withHeaders(['Origin' => 'http://localhost:5173'])
        ->postJson('/api/v1/login', ['email' => 'me@example.com', 'password' => $password])
        ->assertNoContent();
});

// Il limite è 12 caratteri: con 12 va bene.
it('accepts a password of exactly 12 characters', function () {
    $password = str_repeat('a', 12);

    $this->artisan('user:create me@example.com Francesco')
        ->expectsQuestion('Password', $password)
        ->expectsQuestion('Repeat the password', $password)
        ->assertSuccessful();

    expect(User::count())->toBe(1);
});

// Con un'email non valida il comando si ferma prima di chiedere la password e non scrive niente.
it('stops when the email is not valid', function () {
    $this->artisan('user:create not-an-email Francesco')->assertFailed();

    expect(User::count())->toBe(0);
});

// Con un'email già usata il comando si ferma e l'utente che c'era non cambia.
it('stops when the email is already used', function () {
    User::factory()->create(['email' => 'me@example.com']);

    $this->artisan('user:create me@example.com Francesco')->assertFailed();

    expect(User::count())->toBe(1);
});

// Con il nome vuoto il comando si ferma e non scrive niente.
it('stops when the name is empty', function () {
    $this->artisan('user:create', ['email' => 'me@example.com', 'name' => ''])->assertFailed();

    expect(User::count())->toBe(0);
});

// Con una password di 11 caratteri il comando si ferma e non scrive niente.
it('stops when the password is shorter than 12 characters', function () {
    $password = str_repeat('a', 11);

    $this->artisan('user:create me@example.com Francesco')
        ->expectsQuestion('Password', $password)
        ->expectsQuestion('Repeat the password', $password)
        ->assertFailed();

    expect(User::count())->toBe(0);
});

// Se le due password sono diverse il comando si ferma e non scrive niente.
it('stops when the two passwords are different', function () {
    $this->artisan('user:create me@example.com Francesco')
        ->expectsQuestion('Password', 'made-up-test-password')
        ->expectsQuestion('Repeat the password', 'made-up-other-password')
        ->assertFailed();

    expect(User::count())->toBe(0);
});
