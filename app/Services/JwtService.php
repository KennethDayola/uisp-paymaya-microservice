<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtService
{
    public function __construct(
        protected string $jwt_secret,
        protected string $algo_key
    ){}

    public function createToken(array $claims, int $ttlSeconds = 3600): string
    {
        $now = time();

        $payload = array_merge([
            'iat' => $now,
            'exp' => $now + $ttlSeconds,
        ], $claims);

        return JWT::encode($payload, $this->jwt_secret, $this->algo_key);
    }

    public function parseToken(string $token): array
    {
        $decoded = JWT::decode($token, new Key($this->jwt_secret, $this->algo_key));

        return (array) $decoded;
    }
}

