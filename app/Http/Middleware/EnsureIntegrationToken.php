<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureIntegrationToken
{
    /**
     * Validate machine-to-machine integration Bearer/Header token for Yayasan Portal & Master Data consumers.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expected = trim((string) config('services.mdm.integration_token', ''));
        if ($expected === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Token integrasi SIAKRE (SIAKRE_INTEGRATION_TOKEN) belum dikonfigurasi pada server.',
            ], 503);
        }

        $provided = trim((string) ($request->bearerToken() ?: $request->header('X-Integration-Token', '')));
        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Token integrasi tidak valid atau tidak disertakan.',
            ], 401);
        }

        return $next($request);
    }
}
