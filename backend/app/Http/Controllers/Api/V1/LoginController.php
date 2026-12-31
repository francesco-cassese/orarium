<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

final class LoginController extends Controller
{
    /**
     * Accende la sessione quando email e password sono giuste (D-021: Sanctum, cookie di sessione).
     *
     * Il frontend non riceve nessun token: l'accesso resta nella sessione, che si riconosce dal cookie.
     * Questa rotta di login la scrivo io, senza Fortify (D-021).
     */
    public function __invoke(LoginRequest $request): Response
    {
        // Senza sessione (la richiesta non arriva da un dominio di SANCTUM_STATEFUL_DOMAINS) il login non può funzionare.
        if (! $request->hasSession()) {
            abort(403, 'Login is only available from the frontend.');
        }

        // Controlla email e password. Se non corrispondono, l'errore torna al frontend come errore di validazione sul campo email.
        if (! Auth::attempt($request->validated())) {
            throw ValidationException::withMessages([
                'email' => 'The provided credentials do not match our records.',
            ]);
        }

        // Dopo l'accesso si rigenera la sessione, come dice la documentazione (session fixation).
        $request->session()->regenerate();

        // Login riuscito: la risposta non ha contenuto (204).
        return response()->noContent();
    }
}
