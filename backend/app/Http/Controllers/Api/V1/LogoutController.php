<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

final class LogoutController extends Controller
{
    /**
     * Chiude la sessione: l'utente esce, la sessione viene resa non valida e il token CSRF viene rigenerato.
     *
     * Il token CSRF è il codice che protegge le richieste che modificano dati.
     */
    public function __invoke(Request $request): Response
    {
        // Come per il login: senza sessione non c'è niente da chiudere e la richiesta non arriva dal frontend.
        if (! $request->hasSession()) {
            abort(403, 'Logout is only available from the frontend.');
        }

        // Toglie l'utente dalla sessione.
        Auth::logout();

        // Rende non valida la sessione, come consiglia la documentazione di Laravel.
        $request->session()->invalidate();

        // Rigenera il token CSRF, come consiglia la documentazione di Laravel.
        $request->session()->regenerateToken();

        // Logout riuscito: la risposta non ha contenuto, come nel login.
        return response()->noContent();
    }
}
