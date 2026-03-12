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

    public function syncPaymentToUisp(int $clientId, float $amount, array $invoiceIds = [], $methodId): ?\App\DTOs\UispPayStatusDto {
        $payload = new \App\DTOs\UispPayStatusDto(
            clientId : $clientId,
            amount: $amount,
            invoiceIds: $invoiceIds,
            methodId: $methodId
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

    public function getPaymentMethods(): array {
        $response = $this->client()->get('payment-methods');
        
        if (!$response->successful()) {
            return [];
        }

        return array_map(
            fn($item) => \App\DTOs\UispPaymentMethodDto::fromArray($item),
            $response->json()
        );
    }

    public function getPaymentMethodByName(string $name): ?\App\DTOs\UispPaymentMethodDto {
        $methods = $this->getPaymentMethods();
        
        foreach ($methods as $method) {
            if ($method->toArray()['name'] === $name) {
                return $method;
            }
        }

        return null;
    }

    public function createUispPaymentMethod($payment_method, $isVisible = true): ?\App\DTOs\UispPaymentMethodDto {
        $fullName = $payment_method . " from uisp microservice";
        
        $existing = $this->getPaymentMethodByName($fullName);
        if ($existing) {
            return $existing;
        }

        $payload = new \App\DTOs\UispPaymentMethodDto(
            name: $fullName,
            isVisible: $isVisible,
            id: ''
        );

        $response = $this->client()->post('payment-methods', $payload->toArray());
        
        try {

            if (!$response->successful()) {
                $errorBody = $response->body();
                \Illuminate\Support\Facades\Log::error('UISP Payment Sync Failed', ['body' => $errorBody]);
                throw new \Exception("UISP API Error: " . $errorBody);
            }

            return \App\DTOs\UispPaymentMethodDto::fromArray($response->json());
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Failed to sync payment method. Reason: " . $e->getMessage(), ['exception' => $e]);
            return null;
        }

    }
}
