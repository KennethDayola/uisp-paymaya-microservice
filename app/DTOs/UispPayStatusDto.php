<?php 


namespace App\DTOs;

class UispPayStatusDto {
    
    public function __construct(
        public readonly int $clientId,
        public readonly float $amount,
        public readonly string $note = 'Paid via Payment Integration',
        public readonly ?array $invoiceIds = [],
    ) {}


    public static function fromArray(array $data): self {
        return new self (
            clientId : $data["clientId"] ?? null,
            amount: $data["amount"] ?? 0,
            note: $data["Paid via Payment Integration"] ?? '',
            invoiceIds: $data["invoiceIds"] ?? []
        );
    }

    public function toArray(): array {
        return [
            'clientId' => $this->clientId,
            'amount' => $this->amount,
            'note' => $this->note,
            'invoiceIds'=> $this->invoiceIds
        ];
    }


}







































?>