<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laravel reads broken JSON as empty input, which would end in a misleading 422 "field is required".
 */
final class RejectMalformedJson
{
    public function handle(Request $request, Closure $next): Response
    {
        $content = $request->getContent();

        abort_if($request->isJson() && $content !== '' && ! json_validate($content), 400, 'The request body is not valid JSON.');

        return $next($request);
    }
}
