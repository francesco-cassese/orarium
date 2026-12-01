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
