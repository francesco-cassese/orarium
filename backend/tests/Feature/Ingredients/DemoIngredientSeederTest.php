<?php

declare(strict_types=1);

use App\Enums\Unit;
use App\Models\Ingredient;
use Database\Seeders\DemoIngredientSeeder;

// Il seeder inserisce tutte le righe della sua lista, né una di più né una di meno.
it('inserts every ingredient of its list', function () {
    app(DemoIngredientSeeder::class)->run();

    expect(Ingredient::count())->toBe(count(DemoIngredientSeeder::INGREDIENTS));
});

// Nessun nome si ripete nella lista: in una demo due righe uguali sembrano un errore.
it('has a different name for every ingredient of the list', function () {
    $names = array_column(DemoIngredientSeeder::INGREDIENTS, 'name');

    expect(count(array_unique($names)))->toBe(count($names));
});

// Ogni riga arriva in tabella con un'unità valida e un prezzo maggiore di zero.
it('gives every ingredient a unit and a price above zero', function () {
    app(DemoIngredientSeeder::class)->run();

    Ingredient::all()->each(function (Ingredient $ingredient) {
        expect($ingredient->unit)->toBeInstanceOf(Unit::class);
        expect($ingredient->price_cents)->toBeGreaterThan(0);
    });
});

// Con la tabella già piena il seeder si rifiuta e non aggiunge righe: lanciato due volte, non crea doppioni.
it('refuses to run when the table is not empty and inserts nothing', function () {
    Ingredient::factory()->create();

    expect(fn () => app(DemoIngredientSeeder::class)->run())->toThrow(RuntimeException::class);
    expect(Ingredient::count())->toBe(1);
});

// A differenza del seeder dei benchmark, questo gira anche in produzione: è fatto per quello.
it('runs in production', function () {
    app()->detectEnvironment(fn () => 'production');

    app(DemoIngredientSeeder::class)->run();

    expect(Ingredient::count())->toBe(count(DemoIngredientSeeder::INGREDIENTS));
});
