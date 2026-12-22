<?php

namespace App\Http\Middleware;

use App\Support\AppUrls;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

use function config;
use function count;

/**
 * With several domains in APP_URL, points `app.url` at the one being visited,
 * so sitemaps, robots.txt, JSON-LD and Inertia props match the canonical tag.
 */
class UseRequestDomain
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var list<string> $urls */
        $urls = config('app.urls', []);

        if (count($urls) > 1) {
            config(['app.url' => AppUrls::forHost($urls, $request->getHost())]);
        }

        return $next($request);
    }
}
