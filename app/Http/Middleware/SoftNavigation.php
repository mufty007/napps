<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Support for resources/js/navigate.js, which submits forms with fetch.
 *
 * A browser's fetch follows redirects on its own and cannot follow one to
 * another site (a payment page), so for those requests a redirect after a
 * form post is handed back as an empty 200 with the target in
 * X-Napps-Location. The script then loads that page itself. The original
 * response object is kept so session and cookie headers still go out.
 */
class SoftNavigation
{
    public const HEADER = 'X-Napps-Nav';

    public const LOCATION = 'X-Napps-Location';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->headers->has(self::HEADER) || $request->isMethod('GET') || $request->isMethod('HEAD')) {
            return $response;
        }

        if ($response instanceof RedirectResponse) {
            $target = $response->getTargetUrl();

            $response->setStatusCode(200);
            $response->setContent('');
            $response->headers->remove('Location');
            $response->headers->set(self::LOCATION, $target);
        }

        return $response;
    }
}
