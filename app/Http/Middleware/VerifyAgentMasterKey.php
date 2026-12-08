<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyAgentMasterKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $sentKey = trim((string) $request->header('X-API-KEY', ''));
        $masterKey = trim((string) config('simonpc.agent_master_key', ''));

        if ($sentKey === '' || $masterKey === '' || ! hash_equals($masterKey, $sentKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized agent request.',
                'data' => null,
            ], 401);
        }

        return $next($request);
    }
}
