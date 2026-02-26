<?php

namespace App\Http\Middleware;

use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JwtMiddleware
{
    public function __construct(
        protected JwtService $jwtService,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $this->extractToken($request);

        if (!$token) {
            return $this->unauthorized();
        }

        try {
            $payload = $this->jwtService->parseToken($token);
            $request->attributes->set('jwt_payload', $payload);
        } catch (\Throwable $e) {
            return $this->unauthorized();
        }

        return $next($request);
    }

    protected function extractToken(Request $request): ?string
    {
        $authHeader = $request->header('Authorization');

        if (is_string($authHeader) && preg_match('/^Bearer\s+(.+)$/i', $authHeader, $matches)) {
            return $matches[1];
        }

        // Optional custom header if you prefer not to use Authorization
        $jwtHeader = $request->header('X-JWT-Token');

        if (is_string($jwtHeader) && $jwtHeader !== '') {
            return $jwtHeader;
        }

        $cookieToken = $request->cookie('auth_token');

        if (is_string($cookieToken) && $cookieToken !== '') {
            return $cookieToken;
        }

        $queryToken = $request->query('token');

        if (is_string($queryToken) && $queryToken !== '') {
            return $queryToken;
        }

        return null;
    }

    protected function unauthorized(): Response
    {
        return response()->json([
            'message' => 'Unauthorized.',
        ], 401);
    }
}

