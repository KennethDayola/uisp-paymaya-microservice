<?php 
namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Client\PendingRequest;


class UispService {

    public function __construct(
        protected string $baseUrl,
    ) {}

    protected function client(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl)
            ->acceptJson()
            ->asJson();
    }

    public function registerClient(
        string $email,
        ?string $firstName = null,
        ?string $lastName = null,
        ?int $clientType = 1,
        ?int $countryId = null,
        ?int $organizationId = null,
    ): Response {
        $payload = [
            'clientType' => $clientType ?? 1,
            'firstName' => $firstName,
            'lastName' => $lastName,
            'countryId' => $countryId,
            'organizationId' => $organizationId,
            'contacts' => [
                [
                    'email' => $email,
                    'isBilling' => true,
                    'isContact' => true,
                ],
            ],
        ];

        $payload = array_filter(
            $payload,
            static fn ($value) => ! is_null($value)
        );

        return $this->client()->post('clients', $payload);
    }

}
