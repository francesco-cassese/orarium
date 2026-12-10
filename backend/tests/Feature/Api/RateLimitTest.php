<?php

declare(strict_types=1);

// Il limite è di 60 richieste al minuto: la sessantunesima dallo stesso indirizzo riceve 429.
it('answers 429 after 60 requests in a minute from the same address', function () {
    foreach (range(1, 60) as $i) {
        $this->getJson('/api/v1/ingredients')->assertOk();
    }

    $this->getJson('/api/v1/ingredients')->assertStatus(429);
});

// Ogni indirizzo ha il suo conteggio: uno che ha finito le richieste non blocca gli altri.
it('counts the requests of every address on its own', function () {
    foreach (range(1, 60) as $i) {
        $this->getJson('/api/v1/ingredients');
    }

    $this->getJson('/api/v1/ingredients')->assertStatus(429);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])
        ->getJson('/api/v1/ingredients')
        ->assertOk();
});

// Il controllo /up della piattaforma sta fuori dal gruppo dell'API e non ha limite.
it('does not limit the health check of the platform', function () {
    foreach (range(1, 70) as $i) {
        $this->get('/up')->assertOk();
    }
});
