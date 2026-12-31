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
     * Ends the session: the user is logged out, the session is invalidated and the CSRF token is renewed.
     */
    public function __invoke(Request $request): Response
    {
        // Come per il login: senza sessione non c'è niente da chiudere e la richiesta non arriva dal frontend.
        if (! $request->hasSession()) {
            abort(403, 'Logout is only available from the frontend.');
        }

        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
