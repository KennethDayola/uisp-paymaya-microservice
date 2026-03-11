<?php 
namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Client\PendingRequest;
use function Pest\Laravel\withHeader;


class UispService {

    public function __construct(
        protected string $baseUrl,
        protected string $apiKey,
    ) {}

    protected function client(): PendingRequest
    {
        return Http::asJson()
            ->withHeader("X-Auth-App-Key", $this->apiKey)
            ->baseUrl($this->baseUrl);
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

    public function identifyUispUser(int $userId): ?\App\DTOs\UispClientDto {
        $response = $this->client()->get("/clients/{$userId}");

        if (!$response->successful()) {
            return null;
        }

        return \App\DTOs\UispClientDto::fromArray($response->json());
    }

    public function IdentifyUispInvoice(string $invoiceNumber): ?\App\DTOs\UispInvoiceDto {
        $response = $this->client()->get("invoices/{$invoiceNumber}");

        if (!$response->successful()) {
            return null;
        }

        return \App\DTOs\UispInvoiceDto::fromArray($response->json());
    }

    public function syncPaymentToUisp(int $clientId, float $amount, array $invoiceIds = []): ?\App\DTOs\UispPayStatusDto {
        $payload = new \App\DTOs\UispPayStatusDto(
            clientId : $clientId,
            amount: $amount,
            invoiceIds: $invoiceIds
        );


        try {
            $response = $this->client()->post("payments", $payload->toArray());

            if (!$response->successful()) {
                $errorBody = $response->body();
                \Illuminate\Support\Facades\Log::error('UISP Payment Sync Failed', ['body' => $errorBody]);
                throw new \Exception("UISP API Error: " . $errorBody);
            }

            return \App\DTOs\UispPayStatusDto::fromArray($response->json());
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Failed to sync payment. Reason: " . $e->getMessage(), ['exception' => $e]);
            return null;
        }
    }
}
