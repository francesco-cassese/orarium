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
     * Starts the session when the credentials are correct (D-021: Sanctum, session cookie).
     */
    public function __invoke(LoginRequest $request): Response
    {
        // Senza sessione (la richiesta non arriva da un dominio di SANCTUM_STATEFUL_DOMAINS) il login non può funzionare.
        if (! $request->hasSession()) {
            abort(403, 'Login is only available from the frontend.');
        }

        if (! Auth::attempt($request->validated())) {
            throw ValidationException::withMessages([
                'email' => 'The provided credentials do not match our records.',
            ]);
        }

        // Dopo l'accesso si rigenera la sessione, come dice la documentazione (session fixation).
        $request->session()->regenerate();

        return response()->noContent();
    }
}
