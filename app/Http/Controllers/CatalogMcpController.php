<?php

namespace App\Http\Controllers;

use App\Support\PublicCatalog;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CatalogMcpController
{
    private const VERSION = '2025-06-18';

    private const TOOL = 'search_clean_station';

    // Stateless Streamable HTTP. GET streams and client sessions are unsupported.
    public function __invoke(Request $request, PublicCatalog $catalog): Response
    {
        if ($request->hasHeader('Origin') && $request->header('Origin') !== rtrim(config('app.url'), '/')) {
            return response('', 403);
        }
        if (! $request->isJson()) {
            return response('', 415);
        }
        if (strlen($request->getContent()) > 16384) {
            return response('', 413);
        }
        if ($request->header('MCP-Protocol-Version', self::VERSION) !== self::VERSION) {
            return response('', 400);
        }

        $rpc = json_decode($request->getContent(), false, 32);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return $this->error(null, -32700, 'Parse error');
        }
        if (! is_object($rpc) || ($rpc->jsonrpc ?? null) !== '2.0' || ! is_string($rpc->method ?? null)) {
            return $this->error(null, -32600, 'Invalid request');
        }
        if (! property_exists($rpc, 'id')) {
            return response('', 202);
        }
        $id = $rpc->id;
        if (! is_int($id) && ! is_string($id)) {
            return $this->error(null, -32600, 'Invalid request');
        }
        $params = $rpc->params ?? new \stdClass;
        if (! is_object($params)) {
            return $this->error($id, -32602, 'Invalid params');
        }

        switch ($rpc->method) {
            case 'initialize':
                $result = [
                    'protocolVersion' => self::VERSION,
                    'capabilities' => ['tools' => (object) []],
                    'serverInfo' => ['name' => 'app.cleanstation/catalog', 'version' => '1.0.0'],
                ];
                break;
            case 'ping':
                $result = (object) [];
                break;
            case 'tools/list':
                $result = ['tools' => [[
                    'name' => self::TOOL,
                    'description' => 'Search public Clean Station laundry services, prices and pickup districts. Omit q for all.',
                    'inputSchema' => [
                        'type' => 'object',
                        'properties' => [
                            'q' => ['type' => 'string', 'maxLength' => 120],
                            'lang' => ['type' => 'string', 'enum' => ['ar', 'en']],
                        ],
                        'additionalProperties' => false,
                    ],
                    'annotations' => ['readOnlyHint' => true],
                ]]];
                break;
            case 'tools/call':
                $args = $params->arguments ?? new \stdClass;
                if (($params->name ?? null) !== self::TOOL || ! is_object($args)
                    || array_diff(array_keys((array) $args), ['q', 'lang'])
                    || ! is_string($args->q ?? '') || mb_strlen($args->q ?? '') > 120
                    || ! in_array($args->lang ?? 'en', ['en', 'ar'], true)) {
                    return $this->error($id, -32602, 'Invalid tool or arguments');
                }
                $q = trim($args->q ?? '');
                $lang = $args->lang ?? (preg_match('/\p{Arabic}/u', $q) ? 'ar' : 'en');
                $result = ['content' => [['type' => 'text', 'text' => $catalog->markdown($lang, $q)]]];
                break;
            default:
                return $this->error($id, -32601, 'Method not found');
        }

        return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'result' => $result]);
    }

    private function error(int|string|null $id, int $code, string $message): Response
    {
        return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'error' => compact('code', 'message')]);
    }
}
