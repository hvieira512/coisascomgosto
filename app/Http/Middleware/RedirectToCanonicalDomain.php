<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The shop answers on www and on .com too; search engines should see one site,
 * so every other name sends the visitor to the same page on coisascomgosto.pt.
 */
class RedirectToCanonicalDomain
{
    private const CANONICAL = 'https://coisascomgosto.pt';

    private const ALIASES = ['www.coisascomgosto.pt', 'coisascomgosto.com', 'www.coisascomgosto.com'];

    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->getHost(), self::ALIASES, true)) {
            return redirect()->away(self::CANONICAL.$request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
