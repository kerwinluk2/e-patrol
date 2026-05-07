<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TenantScoped
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        
        if (!$user || !$user->tenant_id) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // Add tenant_id to all queries via model global scopes would be ideal
        // For now, we enforce it in controllers
        return $next($request);
    }
}