<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;

final class CurrentUserController extends Controller
{
    /**
     * Returns the logged in user (the route is behind auth:sanctum).
     */
    public function __invoke(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
