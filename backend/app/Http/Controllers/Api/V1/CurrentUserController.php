<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;

final class CurrentUserController extends Controller
{
    /**
     * Restituisce l'utente che ha fatto il login.
     *
     * La rotta `GET /user` ha il middleware `auth:sanctum` (in routes/api.php): senza sessione valida
     * la richiesta non arriva qui.
     */
    public function __invoke(Request $request): UserResource
    {
        // Con il middleware, qui l'utente c'è sempre: lo trasformo nella forma che il frontend riceve (UserResource).
        return new UserResource($request->user());
    }
}
