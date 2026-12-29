<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The shop answers on www and on .pt too; search engines should see one site,
 * so every other name sends the visitor to the same page on coisascomgosto.com.
 */
class RedirectToCanonicalDomain
{
    private const CANONICAL = 'https://coisascomgosto.com';

    private const ALIASES = ['www.coisascomgosto.com', 'coisascomgosto.pt', 'www.coisascomgosto.pt'];

    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->getHost(), self::ALIASES, true)) {
            return redirect()->away(self::CANONICAL.$request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
