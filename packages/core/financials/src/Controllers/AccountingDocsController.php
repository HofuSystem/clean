<?php

namespace Core\Financials\Controllers;

use Illuminate\Http\Response;

final class AccountingDocsController
{
    private const HOST = 'https://cleanstation.app';

    private const HEADERS = [
        'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'no-referrer',
        'Cache-Control' => 'private, no-store',
    ];

    private const FILES = [
        'postman' => 'CleanStation.postman_collection.json',
        'openapi' => 'openapi.json',
        'dictionary' => 'DATA-DICTIONARY.md',
    ];

    public function show(): Response
    {
        $spec = json_decode($this->document('openapi'), true, 512, JSON_THROW_ON_ERROR);
        $resources = [];
        foreach ($spec['paths'] as $path => $operations) {
            if ($path === '/api/v1/accounting') {
                continue;
            }
            $get = $operations['get'];
            $body = $get['responses'][200]['content']['application/json'];
            $resources[basename($path)] = [
                'summary' => explode("\n\n", $get['description'])[0],
                'fields' => $body['schema']['properties']['data']['items']['properties'],
                'example' => $body['example'] ?? null,
            ];
        }

        return response()->view('financials::accounting.docs', [
            'baseUrl' => self::HOST.'/api/v1/accounting',
            'resources' => $resources,
        ], 200, self::HEADERS);
    }

    public function download(string $file): Response
    {
        $name = $file === 'postman' ? 'CleanStation-Live.postman_collection.json' : self::FILES[$file];

        return response($this->document($file), 200, self::HEADERS + [
            'Content-Type' => $file === 'dictionary' ? 'text/markdown; charset=UTF-8' : 'application/json',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ]);
    }

    private function document(string $file): string
    {
        $contents = file_get_contents(base_path('docs/accounting/client/'.self::FILES[$file]));

        return strtr($contents, [
            'https://example.invalid' => self::HOST,
            '{{accounting_token}}' => '{{vault:accounting_token}}',
            'CleanStation Accounting v1' => 'CleanStation Accounting v1 - Live',
        ]);
    }
}
