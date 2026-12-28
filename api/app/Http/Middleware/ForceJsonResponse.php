<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laravel returns errors as web pages or redirects unless the client asks for JSON, so every API request asks for it.
 */
final class ForceJsonResponse
{
    /**
     * The API documentation of API Platform. It chooses its own format and answers 406 to application/json.
     */
    private const array DOCUMENTATION = ['api/docs', 'api/docs.*', 'api/contexts/*', 'api/errors/*'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/*') && ! $request->is(self::DOCUMENTATION)) {
            $request->headers->set('Accept', 'application/json');
        }

        return $next($request);
    }
}
