<?php

declare(strict_types=1);

use App\Models\Ingredient;

// Con API_READ_ONLY acceso le letture funzionano come sempre.
it('still answers reads when the API is read-only', function () {
    config(['api.read_only' => true]);
    $ingredient = Ingredient::factory()->create();

    $this->getJson('/api/v1/ingredients')->assertOk();
    $this->getJson("/api/v1/ingredients/{$ingredient->id}")->assertOk();
});

// Con API_READ_ONLY acceso creare, modificare e cancellare danno 405 e non toccano il database.
it('rejects writes with 405 when the API is read-only', function () {
    config(['api.read_only' => true]);
    $ingredient = Ingredient::factory()->create();

    $this->postJson('/api/v1/ingredients', [
        'name' => 'Farina 00',
        'unit' => 'kg',
        'price_cents' => 120,
    ])->assertStatus(405)->assertHeader('Allow', 'GET, HEAD');

    $this->putJson("/api/v1/ingredients/{$ingredient->id}", [
        'name' => 'Burro',
        'unit' => 'kg',
        'price_cents' => 1400,
    ])->assertStatus(405);

    $this->deleteJson("/api/v1/ingredients/{$ingredient->id}")->assertStatus(405);

    expect(Ingredient::count())->toBe(1);
    $this->assertDatabaseHas('ingredients', ['id' => $ingredient->id, 'name' => $ingredient->name]);
});

// Senza l'impostazione le scritture funzionano: è il comportamento di sempre.
it('does not block writes by default', function () {
    expect(config('api.read_only'))->toBeFalse();

    $this->postJson('/api/v1/ingredients', [
        'name' => 'Farina 00',
        'unit' => 'kg',
        'price_cents' => 120,
    ])->assertCreated();
});
