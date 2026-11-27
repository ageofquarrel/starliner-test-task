<?php

declare(strict_types=1);

namespace App\DTO;

abstract class DTO
{
    abstract public static function fromArray(array $data): static;

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
