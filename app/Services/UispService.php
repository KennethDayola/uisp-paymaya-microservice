<?php 
namespace App\Services;

use App\Mail\UispInvoiceMail;
use App\Models\Payment;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Client\PendingRequest;
use Mail;
use URL;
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
        $response = $this->client()->get("invoices", ['number' => $invoiceNumber]);

        if (!$response->successful()) {
            return null;
        }

        $invoices = $response->json();

        if (empty($invoices)) {
            return null;
        }

        return \App\DTOs\UispInvoiceDto::fromArray($invoices[0]);
    }

   
    public function resolveInvoicePayContext(string $invoiceNo): ?array
    {
        if ($invoiceNo === '') {
            return null;
        }

        $invoiceUser = $this->IdentifyUispInvoice($invoiceNo);
        $clientId = $invoiceUser?->clientId;
        $uispRegisteredUser = $clientId ? $this->identifyUispUser($clientId) : null;

        if (! $invoiceUser || ! $uispRegisteredUser) {
            return null;
        }

        return [
            'uisp_user' => $uispRegisteredUser,
            'invoice' => $invoiceUser,
        ];
    }

    public function syncPaymentToUisp(int $clientId, float $amount, string $methodId, ?int $invoiceId = null): ?\App\DTOs\UispPayStatusDto {
        $payload = new \App\DTOs\UispPayStatusDto(
            clientId: $clientId,
            amount: $amount,
            methodId: $methodId,
            invoiceId: $invoiceId
        );


        try {
            $response = $this->client()->post("payments", $payload->toArray());


            if (!$response->successful()) {
                $errorBody = $response->body();
                \Illuminate\Support\Facades\Log::error('UISP Payment Sync Failed', ['body' => $errorBody]);
                throw new Exception("UISP API Error: " . $errorBody);
            }

            return \App\DTOs\UispPayStatusDto::fromArray($response->json());
        } catch (Exception $e) {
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

    public function createUispPaymentMethod($payment_method, $visible = true): ?\App\DTOs\UispPaymentMethodDto {
        $fullName = $payment_method . " from uisp microservice";
        
        $existing = $this->getPaymentMethodByName($fullName);
        if ($existing) {
            return $existing;
        }

        $payload = new \App\DTOs\UispPaymentMethodDto(
            name: $fullName,
            visible: $visible,
            id: ''
        );

        $response = $this->client()->post('payment-methods', $payload->toArray());
        
        try {

            if (!$response->successful()) {
                $errorBody = $response->body();
                \Illuminate\Support\Facades\Log::error('UISP Payment Sync Failed', ['body' => $errorBody]);
                throw new Exception("UISP API Error: " . $errorBody);
            }

            return \App\DTOs\UispPaymentMethodDto::fromArray($response->json());
        } catch (Exception $e) {
            \Illuminate\Support\Facades\Log::error("Failed to sync payment method. Reason: " . $e->getMessage(), ['exception' => $e]);
            return null;
        }

    }

    public function uispReceipt(int $paymentMethodId): bool {
        try {
            $response = $this->client()->patch('payments/'.$paymentMethodId.'/send-receipt');

            if (!$response->successful()) {
                $errorBody = $response->body();
                \Illuminate\Support\Facades\Log::error('UISP receipt failed', ['body' => $errorBody]);
                throw new Exception('UISP API ERROR'. $errorBody);
            }

            return true;

        } catch (Exception $e) {
            \Illuminate\Support\Facades\Log::error("Failed to sync payment method. Reason: " . $e->getMessage(), ['exception' => $e]);
            return false;
        }
    }

    public function uispSendInvoiceMail(int $clientId, string $invoiceNumber): bool {
        try {
           $uispClientData = $this->identifyUispUser($clientId);
           $invoiceData = $this->IdentifyUispInvoice($invoiceNumber);

            $dt = Carbon::parse($invoiceData->dueDate);
            $totalMinutesDue = (int) ($dt->timestamp / 60);

            $signedUrl = URL::temporarySignedRoute(
                'uisp.invoice',
                now()->addMinutes($totalMinutesDue),
                ['invoiceNo' => $invoiceData->number]
            );

            Mail::to($uispClientData->email)->send(new UispInvoiceMail(
                $invoiceData->number,
                $invoiceData->dueDate,
                $invoiceData->total,
                $invoiceData->items,
                $signedUrl
            ));

           return true;
        } catch (Exception $e) {
            \Illuminate\Support\Facades\Log::error('uisp send invoice failed'.$e);
            return false;
        }
    }

   
    public function syncPaymentAndSendReceipt(Payment $payment): bool
    {
        if ($payment->is_receipt_sent) {
            return true;
        }

        if (!$payment->is_synced_to_uisp || empty($payment->uisp_payment_id)) {
            $payment->loadMissing('invoices');

            if ($payment->invoices->isEmpty()) {
                \Illuminate\Support\Facades\Log::warning('Cannot sync payment to UISP: no invoices found', [
                    'payment_id' => $payment->id,
                ]);
                return false;
            }

            $invoicesByClient = $payment->invoices->groupBy('uisp_customer_id');
            $allSuccessful = true;
            $lastUispPaymentId = null;

            foreach ($invoicesByClient as $clientId => $invoices) {
                $invoiceId = null;
                $firstInvoice = $invoices->first();

                if ($firstInvoice) {
                    $uispInv = $this->IdentifyUispInvoice($firstInvoice->invoice_no);
                    if ($uispInv && $uispInv->id) {
                        $invoiceId = (int) $uispInv->id;
                    }
                }

                $response = $this->syncPaymentToUisp(
                    (int) $clientId,
                    (float) $payment->total_amount,
                    (string) $payment->uisp_method_id,
                    $invoiceId
                );

                if ($response) {
                    $lastUispPaymentId = $response->id;
                } else {
                    $allSuccessful = false;
                    \Illuminate\Support\Facades\Log::error('Failed to sync payment to UISP (fast path)', [
                        'payment_id' => $payment->id,
                        'uisp_customer_id' => $clientId,
                    ]);
                }
            }

            if (!$allSuccessful || $lastUispPaymentId === null) {
                return false;
            }

            $payment->forceFill([
                'is_synced_to_uisp' => true,
                'uisp_payment_id'   => $lastUispPaymentId,
            ])->save();
        }

        if (empty($payment->uisp_payment_id)) {
            return false;
        }

        $isReceiptSent = $this->uispReceipt(paymentMethodId: (int) $payment->uisp_payment_id);

        if (!$isReceiptSent) {
            return false;
        }

        $payment->forceFill(['is_receipt_sent' => true])->save();
        return true;
    }
}
