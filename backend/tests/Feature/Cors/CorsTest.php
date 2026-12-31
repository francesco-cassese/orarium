<?php

declare(strict_types=1);

// Verifica il valore predefinito (l'origine locale di Vite): nei test non si imposta la configurazione.
it('allows the configured frontend origin', function () {
    $origin = 'http://localhost:5173';

    $this->withHeaders(['Origin' => $origin])
        ->getJson('/api/v1/health')
        ->assertHeader('Access-Control-Allow-Origin', $origin);
});

// Con una sola origine permessa la libreria risponde sempre con quella: basta che non coincida con l'origine della richiesta né sia "*".
it('does not allow any other origin', function () {
    $origin = 'https://evil.example';

    $response = $this->withHeaders(['Origin' => $origin])
        ->getJson('/api/v1/health');

    expect($response->headers->get('Access-Control-Allow-Origin'))
        ->not->toBe($origin);
    expect($response->headers->get('Access-Control-Allow-Origin'))
        ->not->toBe('*');
});

// Con il cookie di sessione il browser accetta la risposta solo se l'API manda questo header.
it('allows credentials for the configured origin', function () {
    $origin = 'http://localhost:5173';

    $this->withHeaders(['Origin' => $origin])
        ->getJson('/api/v1/health')
        ->assertHeader('Access-Control-Allow-Credentials', 'true');
});

// Prima di un POST con JSON il browser manda una richiesta OPTIONS: deve avere gli stessi header.
it('answers the preflight of the login with credentials allowed', function () {
    $origin = 'http://localhost:5173';

    $this->call('OPTIONS', '/api/v1/login', [], [], [], [
        'HTTP_ORIGIN' => $origin,
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
    ])
        ->assertHeader('Access-Control-Allow-Origin', $origin)
        ->assertHeader('Access-Control-Allow-Credentials', 'true');
});

// La rotta che consegna il cookie CSRF di Sanctum sta fuori da /api: è nei percorsi di CORS.
it('answers the CSRF cookie route with the CORS headers', function () {
    $origin = 'http://localhost:5173';

    $this->withHeaders(['Origin' => $origin])
        ->getJson('/sanctum/csrf-cookie')
        ->assertHeader('Access-Control-Allow-Origin', $origin)
        ->assertHeader('Access-Control-Allow-Credentials', 'true');
});
