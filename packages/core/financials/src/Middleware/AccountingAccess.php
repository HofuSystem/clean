<?php

namespace Core\Financials\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

final class AccountingAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $hash = (string) config('accounting.token_hash');
        $expiry = (string) config('accounting.expires_at');
        $header = $request->header('Authorization', '');

        if (! $request->isSecure() || ! ctype_digit($expiry) || (int) $expiry <= time()
            || ! preg_match('/^Bearer (csacct_[a-f0-9]{64})$/Di', $header, $matches)
            || ! hash_equals($hash, hash('sha256', $matches[1]))) {
            $response = response()->json(['error' => 'unauthorized'], 401, ['WWW-Authenticate' => 'Bearer']);
        } else {
            $response = $next($request);
        }

        Log::info('Accounting API', [
            'ip' => $request->ip(),
            'resource' => substr((string) $request->route('resource'), 0, 64),
            'status' => $response->getStatusCode(),
        ]);

        return $response->header('Cache-Control', 'private, no-store');
    }
}
