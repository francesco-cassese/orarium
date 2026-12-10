<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Con API_READ_ONLY acceso l'API risponde solo alle letture: tutto il resto riceve 405.
 */
class RejectWritesWhenReadOnly
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $isRead = in_array($request->method(), ['GET', 'HEAD'], true);

        if (config('api.read_only') && ! $isRead) {
            abort(405, 'The API is read-only.', ['Allow' => 'GET, HEAD']);
        }

        return $next($request);
    }
}
