<?php

namespace App\Http\Middleware;

use App\Support\PublicCatalog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\AcceptHeader;
use Symfony\Component\HttpFoundation\Response;

class AgentContent
{
    public function handle(Request $request, Closure $next): Response
    {
        $accept = AcceptHeader::fromString($request->header('Accept'))->all();
        $markdown = ($accept['text/markdown'] ?? null)?->getQuality() ?? 0;
        $html = ($accept['text/html'] ?? $accept['text/*'] ?? $accept['*/*'] ?? null)?->getQuality() ?? 0;
        if ($markdown > 0 && $markdown >= $html) {
            $endpoint = url('/.well-known/search');
            $documentation = url('/catalog.openapi.json');
            $body = "---\nagent:\n  endpoint: \"$endpoint?q={query}\"\n  method: GET\n  instructions: Search public services, prices and pickup districts by keyword.\n  documentation: \"$documentation\"\n---\n\n";
            $body .= app(PublicCatalog::class)->markdown(app()->getLocale(), '', $request->routeIs('pricing'));
            $response = response($body, 200, ['Content-Type' => 'text/markdown; charset=utf-8']);
        } else {
            $response = $next($request);
        }

        $response->setVary('Accept', false);
        $response->headers->set('Link', '</.well-known/api-catalog>; rel="api-catalog", </.well-known/ai-catalog.json>; rel="ai-catalog", </catalog.openapi.json>; rel="service-desc"', false);

        return $response;
    }
}
