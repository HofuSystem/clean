<?php

namespace App\Http\Controllers;

use App\Support\PublicCatalog;
use Illuminate\Http\Request;

class AgentController
{
    private const SKILL = '/.well-known/agent-skills/clean-station/SKILL.md';

    private const DESCRIPTION = 'Find public Clean Station laundry services, prices and pickup areas in Arabic or English.';

    private const CARD = 'application/mcp-server-card+json';

    private const HEADERS = [
        'Access-Control-Allow-Origin' => '*',
        'Cache-Control' => 'public, max-age=3600',
        'X-Content-Type-Options' => 'nosniff',
    ];

    public function search(Request $request, PublicCatalog $catalog)
    {
        $query = $request->query->all();
        $q = $query['q'] ?? '';
        $lang = $query['lang'] ?? null;
        if (! is_string($q) || mb_strlen($q) > 120 || ! in_array($lang, [null, 'en', 'ar'], true)) {
            return response()->json(['error' => 'Invalid query or language'], 400);
        }
        $lang ??= preg_match('/\p{Arabic}/u', $q) ? 'ar' : 'en';

        return response($catalog->markdown($lang, trim($q)), 200, [
            'Content-Type' => 'text/markdown; charset=utf-8',
            'Content-Language' => $lang,
            'Accept-Query' => 'q',
            'Access-Control-Allow-Origin' => '*',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function apiCatalog()
    {
        return response()->json(['linkset' => [[
            'anchor' => url('/.well-known/search'),
            'service-desc' => [['href' => url('/catalog.openapi.json'), 'type' => 'application/vnd.oai.openapi+json']],
            'service-doc' => [['href' => url(self::SKILL), 'type' => 'text/markdown']],
        ]]], 200, self::HEADERS + ['Content-Type' => 'application/linkset+json']);
    }

    public function openApi()
    {
        return response()->json([
            'openapi' => '3.1.0',
            'info' => ['title' => 'Clean Station public catalog', 'version' => '1.0.0'],
            'servers' => [['url' => url('/')]],
            'paths' => ['/.well-known/search' => ['get' => [
                'operationId' => 'search_clean_station',
                'summary' => self::DESCRIPTION,
                'parameters' => [
                    ['name' => 'q', 'in' => 'query', 'schema' => ['type' => 'string', 'maxLength' => 120]],
                    ['name' => 'lang', 'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['ar', 'en']]],
                ],
                'responses' => ['200' => [
                    'description' => 'Matching services, pickup districts and prices in SAR',
                    'content' => ['text/markdown' => ['schema' => ['type' => 'string']]],
                ]],
            ]]],
        ], 200, self::HEADERS + ['Content-Type' => 'application/vnd.oai.openapi+json']);
    }

    public function aiCatalog()
    {
        return response()->json([
            'specVersion' => '1.0',
            'entries' => [[
                'identifier' => 'urn:air:cleanstation.app:mcp:catalog',
                'type' => self::CARD,
                'url' => url('/mcp/server-card'),
                'displayName' => 'Clean Station public catalog',
                'representativeQueries' => ['Which laundry services are available in Riyadh?', 'كم سعر غسيل الثوب؟'],
            ]],
        ], 200, self::HEADERS + ['Content-Type' => 'application/ai-catalog+json']);
    }

    public function card()
    {
        return response()->json([
            '$schema' => 'https://static.modelcontextprotocol.io/schemas/v1/server-card.schema.json',
            'name' => 'app.cleanstation/catalog',
            'version' => '1.0.0',
            'description' => self::DESCRIPTION,
            'remotes' => [['type' => 'streamable-http', 'url' => url('/mcp')]],
        ], 200, self::HEADERS + ['Content-Type' => self::CARD]);
    }

    public function skills()
    {
        return response()->json([
            '$schema' => 'https://schemas.agentskills.io/discovery/0.2.0/schema.json',
            'skills' => [[
                'name' => 'clean-station',
                'description' => self::DESCRIPTION,
                'type' => 'skill-md',
                'url' => self::SKILL,
                'digest' => 'sha256:'.hash('sha256', $this->instructions()),
            ]],
        ], 200, self::HEADERS);
    }

    public function skill()
    {
        return response($this->instructions(), 200, self::HEADERS + ['Content-Type' => 'text/markdown; charset=utf-8']);
    }

    private function instructions(): string
    {
        $description = self::DESCRIPTION;
        $base = url('/');

        return <<<MD
---
name: clean-station
description: $description
---

# Clean Station

Use GET $base/.well-known/search?q=shirt&lang=en with a URL-encoded item, service or district name.
For pickup coverage, search by district and city. Confirm address eligibility and available times in the app.
Use lang=ar for Arabic. Omit q for the full public catalog. Never include personal data.
For current prices request $base/ar/pricing or $base/en/pricing with Accept: text/markdown.
Quote the service, unit, bag capacity and applicable extras in SAR. Cite the linked page.
If a price is absent, say it is unavailable. Booking, payments and account access are unsupported.
MD;
    }
}
