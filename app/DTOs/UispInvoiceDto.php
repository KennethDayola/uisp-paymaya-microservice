<?php

namespace App\DTOs;

class UispInvoiceDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $number,
        public readonly ?int $clientId,
        public readonly float $total,
        public readonly float $amountToPay,
        public readonly array $items,
        public readonly ?string $dueDate,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? 0,
            number: $data['number'] ?? '',
            clientId: $data['clientId'] ?? null,
            total: (float) ($data['total'] ?? 0),
            amountToPay: (float) ($data['amountToPay'] ?? 0),
            items: $data['items'] ?? [],
            dueDate: $data['dueDate'] ?? null,
        );
    }
}
