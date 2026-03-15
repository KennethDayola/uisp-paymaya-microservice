<?php 

namespace App\DTOs;

class UispClientWebHookDto {

    public function __construct(
        private readonly int $clientId,
        private readonly string $number,
    ) {}

    public static function fromArray(array $data): self {
        return new self (
            clientId: $data['extraData']['entity']['clientId'] ?? null,
            number: $data['extraData']['entity']['number'] ?? null
        );
    }

    public function getClientId(): int {
        return $this->clientId;
    }

    public function getInvoiceNumber(): string {
        return $this->number;
    }

}

















































?>