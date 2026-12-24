<?php

namespace App\Support;

use Illuminate\Http\Request;

class CanonicalUrl
{
    public static function fromRequest(Request $request, string $baseUrl): string
    {
        $query = array_filter($request->query(), function ($key) {
            $key = strtolower((string) $key);

            return ! str_starts_with($key, 'utm_') && ! in_array($key, [
                'gclid', 'dclid', 'fbclid', 'msclkid', 'gbraid', 'wbraid',
                'gad_source', 'gad_campaignid', 'srsltid', 'mc_cid', 'mc_eid',
            ], true);
        }, ARRAY_FILTER_USE_KEY);
        if (preg_match('~^/(ar|en)/blogs/?$~', $request->getPathInfo()) && ($query['page'] ?? null) === '1') {
            unset($query['page']);
        }
        if (in_array(rtrim($request->getPathInfo(), '/'), ['/ar', '/en'], true)) {
            foreach (['p', 'page_id'] as $key) {
                if (isset($query[$key]) && is_string($query[$key]) && ctype_digit($query[$key])) {
                    unset($query[$key]);
                }
            }
        }
        ksort($query);
        $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);

        $path = $request->getPathInfo();
        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }

        return rtrim($baseUrl, '/').$path.($queryString !== '' ? '?'.$queryString : '');
    }
}
