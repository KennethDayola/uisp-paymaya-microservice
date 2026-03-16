<?php

namespace App\DTOs;

class UispClientDto
{
    public function __construct(
        public readonly int $id,
        public readonly ?string $firstName,
        public readonly ?string $lastName,
        public readonly ?string $companyName,
        public readonly ?string $organizationName,
        public readonly ?string $email,
    ) {}

    public static function fromArray(array $data): self
    {
        $contacts = $data['contacts'] ?? [];
        $email = null;

        if (!empty($contacts)) {
            $email = $contacts[0]['email'] ?? null;
        }

        return new self(
            id: $data['id'] ?? 0,
            firstName: $data['firstName'] ?? null,
            lastName: $data['lastName'] ?? null,
            companyName: $data['companyName'] ?? null,
            organizationName: $data['organizationName'] ?? null,
            email: $email,
        );
    }
}
