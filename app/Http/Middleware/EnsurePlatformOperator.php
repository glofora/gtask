<?php

namespace App\Http\Middleware;

use App\Services\RbacService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformOperator
{
    public function __construct(private readonly RbacService $rbac) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $this->rbac->isPlatformOperator($user)) {
            return response()->json([
                'message' => 'Restricted to the configured platform approval/limit operator email.',
            ], 403);
        }

        return $next($request);
    }
}
