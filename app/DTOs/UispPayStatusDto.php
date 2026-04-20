<?php 


namespace App\DTOs;

class UispPayStatusDto {
    
    public function __construct(
        public readonly int $clientId,
        public readonly float $amount,
        public readonly ?string $methodId,
        public readonly string $note = 'Paid via Microservice Payment Integration',
        public readonly ?int $invoiceId = null,
        public readonly ?int $id = null,
    ) {}


    public static function fromArray(array $data): self {
        return new self (
            clientId : $data["clientId"] ?? null,
            amount: $data["amount"] ?? 0,
            note: $data["note"] ?? '',
            invoiceId: $data["invoiceId"] ?? ($data["invoiceIds"][0] ?? null),
            methodId: $data["methodId"] ?? null,
            id: $data["id"] ?? null,
        );
    }

    public function toArray(): array {
        return [
            'clientId' => $this->clientId,
            'amount' => $this->amount,
            'note' => $this->note,
            'invoiceIds'=> $this->invoiceId ? [$this->invoiceId] : [],
            'methodId' => $this->methodId,
        ];
    }

}







































?>