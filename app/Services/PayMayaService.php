<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class PayMayaService
{
    protected $baseUrl;
    protected $publicKey;

    public function __construct()
    {
        $this->baseUrl   = config('services.paymaya.base_url');
        $this->publicKey = config('services.paymaya.public_key');
    }

    public function createCheckout(array $data)
    {
        $response = Http::withHeaders([
            'Authorization' => 'Basic ' . base64_encode($this->publicKey . ':'),
            'Content-Type'  => 'application/json',
        ])->post("{$this->baseUrl}/checkout/v1/checkouts", $data);

        return $response->json();
    }

}