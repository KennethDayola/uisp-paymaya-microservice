<?php 


namespace App\DTOs;

class UispPaymentMethodDto {


    public function __construct(
        private readonly string $name,
        private readonly bool $isVisible,
        private readonly ?string $id = '',

    ) {}

    public static function fromArray (array $data): self {
        return new self (
            name: $data["name"] ?? '',
            isVisible: $data["isVisible"] ?? false,
            id: $data["id"] ?? ''
        );
    }

    public function toArray (): array {
        return [
            "name"=> $this->name,
            "isVisible"=> $this->isVisible,
        ];
    }

    public function getId(): ?string {
        return $this->id;
    }
}















































?>