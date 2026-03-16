<?php 


namespace App\DTOs;

class UispPaymentMethodDto {


    public function __construct(
        private readonly string $name,
        private readonly bool $visible,
        private readonly ?string $id = '',

    ) {}

    public static function fromArray (array $data): self {
        return new self (
            name: $data["name"] ?? '',
            visible: $data["visible"] ?? false,
            id: $data["id"] ?? ''
        );
    }

    public function toArray (): array {
        return [
            "name"=> $this->name,
            "visible"=> $this->visible,
        ];
    }

    public function getId(): ?string {
        return $this->id;
    }
}















































?>