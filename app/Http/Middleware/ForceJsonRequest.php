<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Normalise API requests to JSON: force Accept header and validate Content-Type on writes.
 */
final class ForceJsonRequest
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('api/*')) {
            return $next($request);
        }

        $request->headers->set('Accept', 'application/json');

        if (
            in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)
            && $request->getContent() !== ''
        ) {
            $contentType = (string) $request->header('Content-Type', '');

            if (! str_contains($contentType, 'application/json')) {
                return response()->json([
                    'message' => 'Content-Type must be application/json.',
                ], 415);
            }
        }

        return $next($request);
    }
}
