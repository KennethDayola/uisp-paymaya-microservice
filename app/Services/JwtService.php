<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtService
{
    protected string $secret;
    protected string $algo;

    public function __construct()
    {
        $this->secret = (string) config('services.jwt.secret', 'change-this-secret');
        $this->algo = (string) config('services.jwt.algo', 'HS256');
    }

    public function createToken(array $claims, int $ttlSeconds = 3600): string
    {
        $now = time();

        $payload = array_merge([
            'iat' => $now,
            'exp' => $now + $ttlSeconds,
        ], $claims);

        return JWT::encode($payload, $this->secret, $this->algo);
    }

    public function parseToken(string $token): array
    {
        $decoded = JWT::decode($token, new Key($this->secret, $this->algo));

        return (array) $decoded;
    }
}

